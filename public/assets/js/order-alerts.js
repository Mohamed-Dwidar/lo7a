/*
 * New-order alerts on every admin page (loaded only for admins with the orders permission, after custom.js).
 * Asks data-poll every 15 seconds, also in a hidden tab: {latest: [{id, code, student, total, url}] newest first,
 * files_received_count, last_id}. New orders → a stacked message each, a sound and a desktop notification (a switch each,
 * see alert-switch.blade.php) and "(N)" before the tab title until the tab is focused.
 * [data-orders-badge] (sidebar) = files_received_count.
 *
 * Kept in this browser (localStorage): orders.last = the last order id seen, so a reload doesn't alert old orders; a browser
 * without it starts from the newest order. orders.alerted = the last id that made a sound: with several tabs open every tab
 * shows the message, one of them makes the sound and the notification. orders.switched =
 * the last change of a switch, for the other tabs. orders.sound_worked = the sound was allowed here once (banner). The switches themselves are saved per admin (data-save); what this browser
 * allows (sound before a click, the notification permission) is asked from the browser each time, never saved.
 */
(function () {
    var config = document.currentScript.dataset;
    var EVERY = 15000, MAX_SHOWN = 4, HIDE_AFTER = 20000;

    var store = {
        get: function (key) {
            try { return localStorage.getItem("lo7a.orders." + key); } catch (e) { return null; }
        },
        set: function (key, value) {
            try { localStorage.setItem("lo7a.orders." + key, value); } catch (e) {}
        },
    };
    var storedId = function (key) {
        var value = store.get(key);
        return value !== null && /^\d+$/.test(value) ? Number(value) : null;
    };

    /* ---------------- what the admin wants (My account, saved in the DB) ---------------- */

    var wanted = { sound: config.alertSound === "1", desktop: config.alertDesktop === "1" };

    function each(selector, callback) {
        document.querySelectorAll(selector).forEach(callback);
    }

    function setWanted(alert, on) {
        wanted[alert] = on;
        show();
        if (on && alert === "sound") play();   // as a test; this click allows it too
        if (on && alert === "desktop") askPermission();

        var failed = function () {
            if (wanted[alert] === on) wanted[alert] = !on;
            show();
            toast(t("error"), "error");
        };
        fetch(config.save, {
            method: "PATCH",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
                "X-Requested-With": "XMLHttpRequest",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify(alert === "sound" ? { alert_sound: on } : { alert_desktop: on }),
        }).then(function (response) {
            if (response.status === 401 || response.status === 419) window.location.reload();   // logged out / an old token
            else if (!response.ok) failed();
            else store.set("switched", JSON.stringify({ alert: alert, on: on, at: Date.now() }));   // tells the other tabs
        }, failed);
    }

    document.addEventListener("change", function (e) {
        var alert = e.target.dataset && e.target.dataset.alertSwitch;
        if (alert) setWanted(alert, e.target.checked);
    });

    // switched in another tab
    window.addEventListener("storage", function (e) {
        if (e.key !== "lo7a.orders.switched" || !e.newValue) return;
        var change = JSON.parse(e.newValue);
        wanted[change.alert] = change.on;
        show();
        checkSound();
    });

    /* ---------------- sound ---------------- */

    var audio = new Audio(config.sound);
    audio.preload = "auto";
    var soundBlocked = false;   // the browser wants a click on the page first (after a reload)
    var soundMissed = false;    // a new order came while it was blocked

    function setBlocked(blocked) {
        soundBlocked = blocked;
        if (!blocked) {
            soundMissed = false;
            store.set("sound_worked", "1");
        }
        show();
    }

    function play() {
        audio.currentTime = 0;
        var playing = audio.play();
        if (playing) playing.then(function () { setBlocked(false); }, function (error) {
            if (!error || error.name !== "NotAllowedError") return;
            soundMissed = true;
            setBlocked(true);
        });
    }

    // Is sound allowed before any click? An AudioContext stays suspended while the browser blocks it, so no sound is needed to know.
    var probe = null;

    function checkSound() {
        var Context = window.AudioContext || window.webkitAudioContext;
        if (!wanted.sound || !Context) return;
        try {
            probe = probe || new Context();
            probe.onstatechange = function () { if (probe.state === "running") setBlocked(false); };
            probe.resume().catch(function () {});
            setTimeout(function () { if (probe.state !== "running") setBlocked(true); }, 500);
        } catch (e) {}
    }

    // any click or key on the page allows it too
    ["click", "keydown"].forEach(function (type) {
        document.addEventListener(type, function () {
            if (wanted.sound && soundBlocked) checkSound();
        });
    });

    /* ---------------- desktop notifications ---------------- */

    // phones: Chrome has the API but refuses to show one (a TypeError, also before the permission is given)
    var desktopBroken = false;
    if ("Notification" in window && window.isSecureContext && Notification.permission !== "granted") {
        try { new Notification(""); } catch (e) { desktopBroken = e.name === "TypeError"; }
    }

    // this browser: "granted" | "ask" | "blocked" | "insecure" (plain http but localhost) | "unsupported"
    function permission() {
        if (!window.isSecureContext) return "insecure";
        if (desktopBroken || !("Notification" in window)) return "unsupported";
        return { granted: "granted", denied: "blocked" }[Notification.permission] || "ask";
    }

    // must run inside a click
    function askPermission() {
        if (permission() === "ask") Notification.requestPermission().then(show);
    }

    // changed in the browser's settings while the page is open
    try {
        navigator.permissions.query({ name: "notifications" }).then(function (status) { status.onchange = show; }, function () {});
    } catch (e) {}

    function notify(title, body, url, tag) {
        if (!wanted.desktop || permission() !== "granted") return;
        try {
            var notification = new Notification(title, { body: body, icon: config.icon, tag: "lo7a-order-" + tag });
            notification.onclick = function () {
                window.focus();
                window.location.href = url;
                notification.close();
            };
        } catch (e) {
            desktopBroken = true;
            show();
        }
    }

    /* ---------------- the switches, My account and the banner ---------------- */

    var closed = false;   // the banner, until the tab is closed
    try { closed = sessionStorage.getItem("lo7a.orders.banner") === "closed"; } catch (e) {}

    function show() {
        var allowed = permission();
        var states = {
            sound: !wanted.sound ? "off" : soundBlocked ? "blocked" : "on",
            desktop: !wanted.desktop ? "off" : allowed === "granted" ? "on" : allowed,
        };
        each("[data-alert-switch]", function (box) { box.checked = wanted[box.dataset.alertSwitch]; });
        each("[data-alert-state]", function (el) {
            var state = states[el.dataset.alertState];
            el.textContent = t("new_order.state." + state);
            el.classList.toggle("is-on", state === "on");
            el.classList.toggle("is-warning", state !== "on" && state !== "off");
        });
        each("[data-alert-permission]", function (el) { el.textContent = t("new_order.permission." + allowed); });
        each("[data-alert-allow]", function (button) { button.hidden = allowed !== "ask"; });
        // every reload blocks the sound until the first click: no banner for that once it worked in this browser, unless an order was missed
        var soundNeedsClick = states.sound === "blocked" && (soundMissed || store.get("sound_worked") !== "1");
        each("[data-alerts-banner]", function (banner) {
            banner.hidden = closed || !(soundNeedsClick || states.desktop === "ask" || states.desktop === "blocked");
        });
    }

    function onClick(selector, callback) {
        each(selector, function (button) { button.addEventListener("click", callback); });
    }

    onClick("[data-alert-test]", play);
    onClick("[data-alert-allow]", askPermission);
    onClick("[data-alerts-enable]", function () {
        if (wanted.sound && soundBlocked) play();
        if (!wanted.desktop) return;
        askPermission();
        // the browser doesn't ask again after a "no": say how to allow it
        if (permission() === "blocked") {
            each("[data-alerts-banner-text]", function (el) { el.textContent = t("new_order.permission.blocked"); });
        }
    });
    onClick("[data-alerts-dismiss]", function () {
        closed = true;
        try { sessionStorage.setItem("lo7a.orders.banner", "closed"); } catch (e) {}
        show();
    });

    show();
    checkSound();

    /* ---------------- messages ---------------- */

    var stack = null;

    function addMessage(title, text, url) {
        if (!stack) {
            stack = document.createElement("div");
            stack.className = "order-alerts";
            stack.setAttribute("role", "status");
            stack.setAttribute("aria-live", "polite");
            document.body.appendChild(stack);
        }
        var item = document.createElement("div");
        var link = document.createElement("a");
        var strong = document.createElement("strong");
        var close = document.createElement("button");
        item.className = "order-alert";
        link.className = "order-alert__link";
        link.href = url;
        strong.textContent = title;
        link.appendChild(strong);
        if (text) {
            var span = document.createElement("span");
            span.textContent = text;
            link.appendChild(span);
        }
        close.type = "button";
        close.className = "btn-close order-alert__close";
        close.setAttribute("aria-label", t("new_order.close"));
        close.addEventListener("click", function () { item.remove(); });
        item.append(link, close);
        stack.prepend(item);

        // the time starts once the admin can see it
        var start = function () {
            if (document.hidden) return;
            document.removeEventListener("visibilitychange", start);
            setTimeout(function () { item.remove(); }, HIDE_AFTER);
        };
        document.addEventListener("visibilitychange", start);
        start();
    }

    /* ---------------- tab title ---------------- */

    var pageTitle = document.title;
    var unseen = 0;

    function countUnseen(count) {
        if (document.hasFocus()) return;
        unseen += count;
        document.title = "(" + unseen + ") " + pageTitle;
    }

    window.addEventListener("focus", function () {
        unseen = 0;
        document.title = pageTitle;
    });

    /* ---------------- poll ---------------- */

    var last = storedId("last");
    var busy = false;
    var stopped = false;

    function remember(id) {
        last = id;
        store.set("last", id);
    }

    function alertOrders(orders) {
        var first = (storedId("alerted") || 0) < orders[0].id;   // no other tab did it
        store.set("alerted", orders[0].id);
        var shown = orders.slice(0, MAX_SHOWN).map(function (order) {
            return { title: t("new_order.title", { code: order.code }), text: order.student + " · " + order.total, url: order.url, tag: order.id };
        });
        if (orders.length > MAX_SHOWN) {
            shown.push({ title: t("new_order.more", { count: orders.length - MAX_SHOWN }), text: "", url: config.orders, tag: "more" });
        }
        // the oldest first: the newest ends on top
        shown.reverse().forEach(function (item) {
            addMessage(item.title, item.text, item.url);
            if (first) notify(item.title, item.text, item.url, item.tag);
        });
        countUnseen(orders.length);
        if (first && wanted.sound) play();
    }

    function poll() {
        if (busy || stopped) return;
        busy = true;
        fetch(config.poll + (last === null ? "" : "?after=" + last), {
            headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
            cache: "no-store",
            signal: window.AbortSignal && AbortSignal.timeout ? AbortSignal.timeout(EVERY) : undefined,
        })
            .then(function (response) {
                // logged out, suspended or the permission was removed
                if (response.redirected || response.status === 401 || response.status === 403) stopped = true;
                if (stopped || !response.ok) throw null;
                return response.json();
            })
            .then(function (json) {
                document.querySelectorAll("[data-orders-badge]").forEach(function (badge) {
                    badge.textContent = json.files_received_count;
                    badge.hidden = !json.files_received_count;
                });
                if (last === null || json.last_id < last) {   // the first poll of this browser, or a rebuilt database
                    remember(json.last_id);
                    store.set("alerted", json.last_id);
                } else if (json.latest.length) {
                    remember(json.last_id);
                    alertOrders(json.latest);
                }
            })
            .catch(function () {})   // offline or a server error: the next poll tries again
            .finally(function () { busy = false; });
    }

    // browsers slow the timers of hidden tabs down to one a minute; a worker's timer keeps its pace
    function every(ms, callback) {
        try {
            var url = URL.createObjectURL(new Blob(["setInterval(function () { postMessage(0); }, " + ms + ");"], { type: "text/javascript" }));
            var worker = new Worker(url);
            worker.onmessage = callback;
            worker.onerror = function () {
                worker.terminate();
                setInterval(callback, ms);
            };
        } catch (e) {
            setInterval(callback, ms);
        }
    }

    poll();
    every(EVERY, poll);
})();
