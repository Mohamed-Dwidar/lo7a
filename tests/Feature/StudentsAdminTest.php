<?php

namespace Tests\Feature;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Modules\CouponModule\app\Services\CouponService;
use Modules\OrderModule\app\Models\Order;
use Modules\OrderModule\app\Models\OrderStatus;
use Modules\StudentModule\app\Models\Student;
use Modules\StudentModule\app\Notifications\SetPasswordNotification;
use Modules\UserModule\app\Models\User;
use Tests\Concerns\CreatesAccounts;
use Tests\Concerns\MakesPdfs;
use Tests\Concerns\PlacesOrders;
use Tests\TestCase;

class StudentsAdminTest extends TestCase
{
    use CreatesAccounts, MakesPdfs, PlacesOrders, RefreshDatabase {
        PlacesOrders::setUp as private setUpOrders;
    }

    private User $admin;

    protected function setUp(): void
    {
        $this->setUpOrders();
        $this->seedPermissions();
        $this->makeRole('students-admin', ['students']);
        $this->admin = $this->makeAdmin('students-admin');
    }

    private function formData(array $data = []): array
    {
        return $data + ['name' => 'Nour Samir', 'phone' => '010-9876 5432', 'email' => 'nour@example.com', 'pickup_point_id' => $this->college->id];
    }

    private function order(?User $user = null, array $data = []): Order
    {
        return $this->placeOk($this->orderData([$this->uploadPdf(1, $user)['uuid']], $data), $user);
    }

    // the list's rows by student id, ordered like the page opens (registered, newest first)
    private function rows(array $params = []): array
    {
        $params += ['columns' => [['data' => 'registered_text', 'name' => 'created_at', 'searchable' => 'false', 'orderable' => 'true']],
            'order' => [['column' => 0, 'dir' => 'desc']]];
        $json = $this->actingAs($this->admin)->getJson(route('admin.students.data', $params + ['draw' => 1, 'start' => 0, 'length' => 50]))->assertOk()->json();

        return collect($json['data'])->keyBy(fn ($row) => (int) str_replace('row-student-', '', $row['DT_RowId']))->all();
    }

    public function test_the_students_permission_is_required(): void
    {
        $this->makeRole('Others', ['orders', 'pricing', 'coupons', 'referrals', 'ratings', 'content', 'admins', 'pickup_points', 'zones']);
        $other = $this->makeAdmin('Others');
        $id = $this->student()->id;
        $requests = [
            ['get', route('admin.students.index')], ['get', route('admin.students.data')], ['get', route('admin.students.create')],
            ['post', route('admin.students.store')], ['get', route('admin.students.show', $id)], ['get', route('admin.students.edit', $id)],
            ['put', route('admin.students.update', $id)], ['patch', route('admin.students.active', $id)],
            ['post', route('admin.students.password_link', $id)], ['delete', route('admin.students.destroy', $id)],
        ];
        foreach ($requests as [$method, $url]) {
            $this->actingAs($other)->json($method, $url)->assertForbidden();
            $this->actingAs($this->user)->json($method, $url)->assertForbidden();   // a student
        }
        $this->actingAs($other)->get(route('admin.dashboard'))->assertOk()->assertDontSee(route('admin.students.index'));

        $this->actingAs($this->admin)->get(route('admin.students.index'))->assertOk()->assertSee(route('admin.students.create'))
            ->assertDontSee(route('admin.orders.index'));
        $this->get(route('admin.students.create'))->assertOk()->assertSee('name="referral_code"', false);
        $this->get(route('admin.students.edit', $id))->assertOk()->assertDontSee('name="referral_code"', false);
    }

    // the student page opens other screens only with their permission
    public function test_the_student_page_follows_the_other_permissions(): void
    {
        $order = $this->order();
        $url = route('admin.students.show', $order->student_id);

        $this->actingAs($this->admin)->get($url)->assertOk()->assertSee('https://wa.me/2010', false)
            ->assertDontSee(route('admin.orders.data'), false)->assertDontSee(route('admin.referrals.show', $order->student_id));
        $super = $this->makeAdmin();
        $this->actingAs($super)->get($url)->assertOk()
            ->assertSee(route('admin.orders.data', ['student_id' => $order->student_id]), false)->assertSee(route('admin.referrals.show', $order->student_id));

        // the orders table holds this student's orders only
        $this->order($this->makeStudent(['pickup_point_id' => $this->college->id]));
        $this->actingAs($super)->getJson(route('admin.orders.data', ['student_id' => $order->student_id, 'draw' => 1, 'start' => 0, 'length' => 50]))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.DT_RowId', 'row-' . $order->id);

        // "All orders of this student" on the order page: the student page, or the searched list without `students`
        $this->get(route('admin.orders.show', $order->id))->assertOk()->assertSee($url);
        $this->makeRole('orders-admin', ['orders']);
        $this->actingAs($this->makeAdmin('orders-admin'))->get(route('admin.orders.show', $order->id))->assertOk()
            ->assertDontSee($url)->assertSee(route('admin.orders.index', ['search' => $this->student()->phone]));
    }

    public function test_add_sends_the_set_password_link(): void
    {
        Notification::fake();
        $friend = $this->student();

        $this->actingAs($this->admin)->postJson(route('admin.students.store'), $this->formData(['referral_code' => strtolower($friend->referral_code),
            'balance' => 500, 'status' => 'inactive', 'password' => 'chosen-by-admin']))->assertOk()->assertJsonPath('message', __('messages.students.created'));

        $student = Student::where('phone', '01098765432')->firstOrFail();
        $this->assertSame([$friend->id, 'active', '0.00', $this->college->id], [$student->referred_by, $student->status, $student->balance, $student->pickup_point_id]);
        $this->assertNotEmpty($student->referral_code);
        $token = null;
        Notification::assertSentTo($student->user, SetPasswordNotification::class, function ($notification) use (&$token, $student) {
            $token = $notification->token;
            $mail = $notification->toMail($student->user);

            return $mail->subject === 'Set your password' && str_contains($mail->actionUrl, $token);
        });

        // no password works before the link is used, and the link works like a reset link
        auth()->logout();
        $this->post(route('login.store'), ['phone' => '01098765432', 'password' => 'chosen-by-admin'])->assertSessionHasErrors('phone');
        $this->post(route('password.update'), ['token' => $token, 'email' => 'nour@example.com', 'password' => 'my-own-pass', 'password_confirmation' => 'my-own-pass'])
            ->assertRedirect(route('login'));
        $this->post(route('login.store'), ['phone' => '01098765432', 'password' => 'my-own-pass'])->assertRedirect(route('account.dashboard'));
    }

    public function test_the_student_stays_when_the_email_fails(): void
    {
        config(['mail.default' => 'broken', 'mail.mailers.broken' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1]]);

        $this->actingAs($this->admin)->postJson(route('admin.students.store'), $this->formData())->assertOk()->assertJsonPath('message', __('messages.students.created_no_email'));
        $this->assertDatabaseHas('students', ['phone' => '01098765432']);
    }

    public function test_password_reset_link(): void
    {
        Notification::fake();
        $url = route('admin.students.password_link', $this->student()->id);

        $this->actingAs($this->admin)->postJson($url)->assertOk();
        Notification::assertSentTo($this->user, ResetPassword::class);
        $this->postJson($url)->assertStatus(422)->assertJsonPath('message', __('passwords.throttled'));   // once a minute
    }

    public function test_mobile_and_email_are_unique_on_edit(): void
    {
        $student = $this->student();
        $other = $this->makeStudent(['phone' => '01111111111', 'email' => 'taken@example.com', 'pickup_point_id' => $this->college->id]);
        $update = fn (array $data) => $this->actingAs($this->admin)->putJson(route('admin.students.update', $student->id), $this->formData($data));

        $update(['phone' => '011 1111 1111', 'email' => 'taken@example.com'])->assertStatus(422)->assertJsonValidationErrors(['phone', 'email']);
        // a deleted student's number and email stay taken
        $other->userable->delete();
        $update(['phone' => '01111111111', 'email' => 'taken@example.com'])->assertStatus(422)->assertJsonValidationErrors(['phone', 'email']);
        $update(['phone' => '0123'])->assertStatus(422)->assertJsonValidationErrors('phone');
        $update(['pickup_point_id' => $this->makeCollege(['is_active' => false])->id])->assertStatus(422)->assertJsonValidationErrors('pickup_point_id');

        // his own ones are fine; nothing else can be changed from the form
        $code = $student->referral_code;
        $update(['phone' => $student->phone, 'email' => $this->user->email, 'balance' => 900, 'referral_code' => 'NEWCODE2'])->assertOk()
            ->assertJsonPath('row.DT_RowId', 'row-student-' . $student->id);
        $student->refresh();
        $this->assertSame(['Nour Samir', '0.00', $code], [$student->name, $student->balance, $student->referral_code]);
        $this->assertSame($this->user->email, $student->user->email);
    }

    public function test_delete_guard(): void
    {
        $delete = fn (User $user) => $this->actingAs($this->admin)->deleteJson(route('admin.students.destroy', $user->userable_id));
        $kept = function (User $user) use ($delete) {
            $delete($user)->assertStatus(422)->assertJsonPath('message', __('messages.students.in_use'));
            $this->assertNotSoftDeleted('students', ['id' => $user->userable_id]);
            $this->get(route('admin.students.show', $user->userable_id))->assertOk()
                ->assertSee(__('messages.students.in_use'))->assertDontSee(__('messages.students.confirm_delete_title'));
        };

        $clean = $this->makeStudent();
        $this->actingAs($this->admin)->get(route('admin.students.show', $clean->userable_id))->assertOk()
            ->assertSee(__('messages.students.confirm_delete_title'))->assertDontSee(__('messages.students.in_use'));
        $delete($clean)->assertOk();
        $this->assertSoftDeleted('students', ['id' => $clean->userable_id]);

        // an order, also a cancelled one
        $order = $this->order();
        $kept($this->user);
        $this->actingAs($this->user)->post(route('account.orders.cancel', $order->id));
        $this->assertSame(OrderStatus::CANCELLED, $order->fresh()->status);
        $kept($this->user);

        // each other record alone
        [$owner, $referee, $paid, $coupon] = [$this->makeStudent(), $this->makeStudent(), $this->makeStudent(), $this->makeStudent()];
        $now = ['created_at' => now(), 'updated_at' => now()];
        DB::table('referral_rewards')->insert(['referrer_id' => $owner->userable_id, 'referee_id' => $referee->userable_id, 'order_id' => $order->id,
            'base_amount' => 10, 'type' => 'percent', 'rate' => 5, 'amount' => 1, 'status' => 'pending'] + $now);
        DB::table('referral_payouts')->insert(['student_id' => $paid->userable_id, 'amount' => 5, 'method' => 'cash', 'paid_by' => $this->admin->id, 'paid_at' => now()] + $now);
        $code = app(CouponService::class)->create(['code' => 'TEST5', 'type' => 'fixed', 'value' => 5, 'is_active' => true]);
        DB::table('coupon_usages')->insert(['coupon_id' => $code->id, 'student_id' => $coupon->userable_id, 'order_id' => $order->id, 'base_amount' => 10, 'discount' => 5] + $now);
        foreach ([$owner, $referee, $paid, $coupon] as $user) {
            $kept($user);
        }
    }

    // total paid / due / refund match the orders' own numbers; a cancelled unpaid order is not due
    public function test_order_totals_and_list_filters(): void
    {
        $orders = collect(range(1, 5))->map(fn () => $this->order());   // 30.00 each
        $this->assertSame('30.00', $orders[0]->total);
        $cancelled = OrderStatus::where('key', OrderStatus::CANCELLED)->value('id');
        foreach ([['paid_amount' => 30], ['paid_amount' => 10], ['paid_amount' => 45], ['paid_amount' => 30, 'order_status_id' => $cancelled],
            ['paid_amount' => null, 'order_status_id' => $cancelled]] as $i => $columns) {
            DB::table('orders')->where('id', $orders[$i]->id)->update($columns);
        }
        $student = $this->student();
        $other = $this->makeStudent();
        $other->userable->update(['status' => 'inactive', 'balance' => 12]);

        $view = $this->actingAs($this->admin)->get(route('admin.students.show', $student->id))->assertOk();
        $this->assertSame(['orders' => 5, 'paid' => 115.0, 'due' => 20.0, 'refund' => 45.0], $view->viewData('totals'));
        $counted = Order::withStatus(...array_diff(OrderStatus::KEYS, [OrderStatus::CANCELLED]))->get();
        $this->assertSame(20.0, (float) $counted->sum(fn ($order) => $order->amountDue()));
        $this->assertSame(45.0, (float) Order::all()->sum(fn ($order) => $order->refundAmount()));

        $rows = $this->rows();
        $this->assertSame([$other->userable_id, $student->id], array_keys($rows));
        $this->assertSame([5, '115.00 EGP'], [$rows[$student->id]['orders_text'], $rows[$student->id]['paid_text']]);
        foreach ([
            [['orders' => 'yes'], $student->id], [['orders' => 'no'], $other->userable_id], [['balance' => 'yes'], $other->userable_id],
            [['status' => 'inactive'], $other->userable_id], [['pickup_point_id' => $this->college->id], $student->id],
            [['search' => ['value' => $this->user->email]], $student->id], [['search' => ['value' => $student->phone]], $student->id],
        ] as [$filters, $id]) {
            $this->assertSame([$id], array_keys($this->rows($filters)), json_encode($filters));
        }
        $this->assertSame([], $this->rows(['registered_to' => now()->subDay()->format('Y-m-d')]));
        $this->assertCount(2, $this->rows(['registered_from' => now()->format('Y-m-d'), 'registered_to' => now()->format('Y-m-d')]));
    }

    public function test_the_active_switch(): void
    {
        $url = route('admin.students.active', $this->student()->id);

        // the row leaves a list filtered by active students
        $this->actingAs($this->admin)->patchJson($url, ['is_active' => 0, 'list' => ['status' => 'active']])->assertOk()->assertJsonPath('row', null);
        $this->assertFalse($this->student()->isActive());
        $this->actingAs($this->user->fresh())->get(route('account.profile.show'))->assertRedirect(route('login'));
        $this->actingAs($this->admin)->patchJson($url, ['is_active' => 1])->assertOk();
        $this->assertTrue($this->student()->isActive());
    }
}
