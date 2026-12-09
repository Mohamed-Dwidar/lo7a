/*
 * Lo7a — page behavior for the admin and student areas (loaded by layoutmodule::partials.body-scripts).
 * Ported from the STRUCTURE reference (Pivot custom.js) onto the DESIGN template (Bootstrap 5):
 *   - forms with data-confirm: SweetAlert2 confirm before submitting
 *   - forms with data-ajax: sent by fetch, JSON answers (row update / list reload / redirect / errors under the fields)
 *   - a[data-modal]: the page opens in the popup (#app-modal), rendered with layoutmodule::modal
 *   - row toggles, dynamic forms (data-show-if / data-disable-if), "select all" of checkbox lists
 *   - [data-copy="#input"]: copy the value of an input (e.g. the referral link)
 *   - [data-generate-code="#input"]: fill the input with a random code (e.g. a coupon code)
 *   - input[data-no-spaces]: spaces can't be typed or pasted (e.g. a coupon code)
 * UI texts come from window.lo7a.lang (messages.js in lang/{locale}/messages.php, set in partials/body-scripts); t('key', {name: value}).
 */

// ------------------------------------------------------------------
// Confirm: forms with data-confirm="message" open a confirm popup before submitting (approve, delete, save, ...).
// Optional: data-confirm-title, data-confirm-button (confirm button text),
// data-confirm-variant = success (brand color) | warning | danger (button color + icon, default danger).
// Forms with data-ajax are sent by ajax (ajaxSubmit), the others normally.
// ------------------------------------------------------------------
function t(key, replace) {
    var text = key.split(".").reduce(function (obj, part) { return obj && obj[part]; }, (window.lo7a && window.lo7a.lang) || {});
    if (typeof text !== "string") return key;
    Object.keys(replace || {}).forEach(function (name) { text = text.split(":" + name).join(replace[name]); });
    return text;
}

function confirmForm(form, onConfirm) {
    var variants = {
        success: { color: "--bs-primary", icon: "question" },   // add / save: the brand color
        warning: { color: "--bs-warning", icon: "warning" },
        danger: { color: "--bs-danger", icon: "warning" },
    };
    var variant = variants[form.dataset.confirmVariant] || variants.danger;
    var color = getComputedStyle(document.documentElement).getPropertyValue(variant.color).trim();

    if (!window.Swal) {
        if (window.confirm(form.dataset.confirm)) onConfirm();
        return;
    }
    Swal.fire({
        title: form.dataset.confirmTitle || t("confirm_title"),
        text: form.dataset.confirm,
        icon: variant.icon,
        showCancelButton: true,
        confirmButtonText: form.dataset.confirmButton || t("yes"),
        cancelButtonText: t("cancel"),
        confirmButtonColor: color || undefined,
        reverseButtons: true,
        focusCancel: true,
    }).then(function (result) {
        if (result.isConfirmed) onConfirm();
    });
}

document.addEventListener("submit", function (e) {
    var form = e.target;
    if (!form.dataset || form.dataset.confirmed || (!form.dataset.confirm && form.dataset.ajax === undefined)) {
        return;
    }
    e.preventDefault();
    // the browser checks (required, email, ...) before asking
    if (!form.reportValidity()) {
        return;
    }

    var send = function () {
        if (form.dataset.ajax !== undefined) {
            ajaxSubmit(form);
        } else {
            form.dataset.confirmed = "1";
            form.submit();
        }
    };
    form.dataset.confirm ? confirmForm(form, send) : send();
});

// ------------------------------------------------------------------
// Messages: small notification at the top end (right in English, left in Arabic; also after a redirect, kept in sessionStorage)
// ------------------------------------------------------------------
function toast(message, icon) {
    if (!message) return;
    if (!window.Swal) {
        alert(message);
        return;
    }
    Swal.fire({ toast: true, position: "top-end", icon: icon || "success", title: message, showConfirmButton: false, timer: 3000, timerProgressBar: true });
}

function toastAfterRedirect(message) {
    try {
        sessionStorage.setItem("toast", message || "");
    } catch (e) {}
}

window.addEventListener("load", function () {
    try {
        var message = sessionStorage.getItem("toast");
        sessionStorage.removeItem("toast");
        if (message) toast(message);
    } catch (e) {}
});

// ------------------------------------------------------------------
// The popup (#app-modal): <a href="..." data-modal> loads the page by ajax (it renders with layoutmodule::modal).
// A page opened from INSIDE the popup remembers the page it came from; a Cancel button
// ([data-bs-dismiss="modal"] in the content, not the × of the header) goes back to it instead of closing.
// ------------------------------------------------------------------
var appModal = {
    stack: [],
    current: null,
    el: function () {
        return document.getElementById("app-modal");
    },
    instance: function () {
        return bootstrap.Modal.getOrCreateInstance(this.el());
    },
    isOpen: function () {
        var modal = this.el();
        return !!(modal && modal.classList.contains("show"));
    },
    remember: function (url, nav) {
        url = new URL(url, window.location.href).href;
        if (nav === "push" && this.current && this.current !== url) {
            this.stack.push(this.current);
        } else if (nav === "saved") {
            var index = this.stack.indexOf(url);
            if (index !== -1) this.stack = this.stack.slice(0, index);
        } else if (nav !== "back") {
            this.stack = [];
        }
        this.current = url;
    },
    back: function () {
        if (!this.stack.length) return false;
        this.open(this.stack.pop(), "back");
        return true;
    },
    open: function (url, nav) {
        var self = this;
        var modal = this.el();
        var body = modal.querySelector(".app-modal__body");
        return fetch(url, { headers: { "X-Requested-With": "XMLHttpRequest", Accept: "text/html" } })
            .then(function (response) {
                // the session ended (redirected to a login page): reload, the user logs in again
                if (response.status === 401 || (response.redirected && /\/(login|admin\/login)\/?$/.test(new URL(response.url).pathname))) {
                    window.location.reload();
                    throw null;
                }
                if (!response.ok) throw response;
                return response.text();
            })
            .then(function (html) {
                body.innerHTML = html;
                self.remember(url, nav);
                var content = body.firstElementChild;
                var size = content && content.dataset.modalSize ? content.dataset.modalSize : "md";
                var dialog = modal.querySelector(".app-modal__dialog");
                dialog.classList.remove("modal-lg", "modal-xl");
                if (size === "lg" || size === "xl") dialog.classList.add("modal-" + size);
                body.querySelectorAll("[data-modal-back]").forEach(function (button) { button.hidden = !self.stack.length; });
                initForms(body);
                self.instance().show();
                setTimeout(function () {
                    var focus = body.querySelector("[autofocus]");
                    if (focus) focus.focus();
                }, 450);
            })
            .catch(function (error) {
                if (error === null) return;
                console.error("Popup " + url, error);
                var reason = error instanceof Response
                    ? (error.status === 404 ? t("page_not_found") : error.status === 403 ? t("page_forbidden") : t("server_error", { status: error.status }))
                    : t("page_error", { message: error && error.message ? error.message : error });
                toast(t("page_failed", { reason: reason }), "error");
            });
    },
    close: function () {
        if (this.isOpen()) this.instance().hide();
    },
};

document.addEventListener("click", function (e) {
    var link = e.target.closest && e.target.closest("a[data-modal]");
    // ctrl / cmd / middle click: open the full page in a new tab as usual
    if (!link || e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) {
        return;
    }
    e.preventDefault();
    appModal.open(link.href, link.closest("#app-modal") && appModal.isOpen() && !link.hasAttribute("data-modal-replace") ? "push" : null);
});

// Cancel inside the popup content (not the × of the header): back to the previous popup page when there is one
document.addEventListener("click", function (e) {
    var cancel = e.target.closest && e.target.closest('#app-modal [data-bs-dismiss="modal"]:not(.app-modal__close)');
    if (!cancel || !appModal.stack.length) return;
    e.preventDefault();
    e.stopImmediatePropagation();
    appModal.back();
}, true);

// ------------------------------------------------------------------
// Ajax forms (data-ajax). The server answers JSON:
//   { message, row: {...} }   -> update the row of the list (null = remove it, e.g. deleted)
//   { message, reload: true } -> reload the lists of the page (added)
//   { message, redirect }     -> where to go when the row / list is not on this page (full page forms)
//   { counts: { name: n } }   -> new numbers for [data-counter="name"]
//   { modal: url }            -> a form in the popup: the popup shows this page after saving
// data-row="{id}" = the list row of the record (row-{id}), its list filters are sent as list[...].
// 422 -> the errors are shown under the fields ([data-field="name"]) or at the top of the form; {message} only -> a toast.
// ------------------------------------------------------------------
function clearFormErrors(form) {
    form.querySelectorAll("[data-ajax-error]").forEach(function (el) { el.remove(); });
    form.querySelectorAll(".is-invalid").forEach(function (el) { el.classList.remove("is-invalid"); });
}

function showFormErrors(form, errors) {
    var template = document.getElementById("field-error-template");
    var summary = [];
    Object.keys(errors).forEach(function (key) {
        var name = key.split(".")[0];
        var wrapper = form.querySelector('[data-field="' + name + '"]');
        var messages = [].concat(errors[key]);
        if (!wrapper || !template) {
            messages.forEach(function (message) { summary.push(message); });
            return;
        }
        wrapper.querySelectorAll("input:not([type=hidden]):not([type=checkbox]):not([type=radio]), select, textarea").forEach(function (input) {
            input.classList.add("is-invalid");
        });
        messages.forEach(function (message) {
            var error = template.content.firstElementChild.cloneNode(true);
            error.textContent = message;
            wrapper.appendChild(error);
        });
    });
    if (summary.length) {
        var box = document.createElement("div");
        box.setAttribute("role", "alert");
        box.dataset.ajaxError = "";
        box.className = "alert alert-danger";
        summary.forEach(function (text) {
            var line = document.createElement("div");
            line.textContent = text;
            box.appendChild(line);
        });
        form.prepend(box);
    }
    var first = form.querySelector("[data-ajax-error]");
    if (first) first.scrollIntoView({ block: "center", behavior: "smooth" });
}

function ajaxSubmit(form) {
    var data = new FormData(form);
    var rowId = form.dataset.row;
    if (rowId && window.dataTables) {
        var filters = window.dataTables.filters(rowId);
        Object.keys(filters).forEach(function (name) { data.append("list[" + name + "]", filters[name]); });
    }

    // the buttons (and the switch of a row toggle) are locked while sending, FormData is already taken
    var buttons = form.querySelectorAll("button[type=submit], [data-toggle-form] input[type=checkbox]");
    buttons.forEach(function (button) { button.disabled = true; });
    form.classList.add("is-sending");
    clearFormErrors(form);
    // a row toggle that fails goes back to its previous position
    var toggle = form.matches("[data-toggle-form]") ? form.querySelector("input[type=checkbox]") : null;
    var failed = function () {
        if (toggle) toggle.checked = !toggle.checked;
    };

    // the attribute, not form.action: a field named "action" hides that property
    fetch(form.getAttribute("action") || window.location.href, {
        method: "POST",   // PUT / PATCH / DELETE go as _method (Laravel)
        body: data,
        headers: { "X-Requested-With": "XMLHttpRequest", Accept: "application/json" },
    })
        .then(function (response) {
            return response.json().catch(function () { return {}; }).then(function (json) {
                return { status: response.status, json: json };
            });
        })
        .then(function (result) {
            var json = result.json;
            // logged out (session ended) / the CSRF token expired: reload, the user logs in again
            if (result.status === 401 || result.status === 419) {
                window.location.reload();
                return;
            }
            if (result.status >= 400) {
                failed();
            }
            if (result.status === 422) {
                if (json.errors) {
                    showFormErrors(form, json.errors);
                } else {
                    toast(json.message || t("check_data"), "error");
                }
                return;
            }
            if (result.status === 404) {
                toast(t("record_not_found"), "error");
                return;
            }
            if (result.status === 403) {
                toast(t("forbidden"), "error");
                return;
            }
            if (result.status >= 400) {
                toast(json.message && result.status < 500 ? json.message : t("error"), "error");
                return;
            }

            Object.keys(json.counts || {}).forEach(function (name) {
                document.querySelectorAll('[data-counter="' + name + '"]').forEach(function (el) {
                    el.textContent = json.counts[name];
                    if (el.hasAttribute("data-hide-zero")) el.hidden = !Number(json.counts[name]);
                });
            });

            var inModal = form.closest("#app-modal");
            var tables = window.dataTables;
            var done = false;
            if ("row" in json && rowId && tables && tables.has(rowId)) {
                done = tables.update(rowId, json.row, data.get("_method") === "DELETE");
            } else if (json.reload && tables) {
                done = tables.reload();
            }

            // a form opened from another popup page: saved → back to that page (not after a delete)
            var backAfter = inModal && !json.modal && appModal.stack.length > 0 && data.get("_method") !== "DELETE";

            if (!done && json.redirect && !backAfter) {
                toastAfterRedirect(json.message);
                window.location.href = json.redirect;
                return;
            }
            toast(json.message);
            if (inModal && json.modal) {
                appModal.open(json.modal, "saved");
            } else if (backAfter) {
                appModal.back();
            } else if (inModal) {
                appModal.close();
            }
        })
        .catch(function () {
            failed();
            toast(t("connection"), "error");
        })
        .finally(function () {
            buttons.forEach(function (button) { button.disabled = false; });
            form.classList.remove("is-sending");
        });
}

// Row toggles (layoutmodule::partials.row-toggle): save as soon as the switch is clicked
document.addEventListener("change", function (e) {
    var form = e.target.closest && e.target.closest("form[data-toggle-form]");
    if (form && e.target.type === "checkbox") {
        form.requestSubmit();
    }
});

// ------------------------------------------------------------------
// Dynamic forms (run on page load and when the popup content is loaded: initForms(root))
//  - [data-show-if="checkbox name"]: shown only while the checkbox is checked ("!checkbox name" = while it is not)
//    [data-show-if="field=value other"]: shown only while the field (a select) has one of the values ("field=" = empty)
//  - [data-disable-if="checkbox name"]: disabled (and emptied) while the checkbox is checked,
//    data-default-from="field": its value when enabled again and empty
//  - [data-checkbox-list] [data-check-all]: ticks / unticks every checkbox of the list (layoutmodule::partials.checkbox-list)
// ------------------------------------------------------------------
function formField(form, name) {
    return form.querySelector('[name="' + name + '"]:not([type=hidden])') || form.querySelector('[name="' + name + '"]');
}

function applyConditions(form) {
    form.querySelectorAll("[data-show-if]").forEach(function (el) {
        var rule = el.dataset.showIf.split("=");
        var not = rule.length === 1 && rule[0].charAt(0) === "!";
        var field = formField(form, not ? rule[0].slice(1) : rule[0]);
        el.hidden = rule.length > 1
            ? !(field && rule[1].split(" ").indexOf(field.value) >= 0)
            : not ? !(field && !field.checked) : !(field && field.checked);
    });
    form.querySelectorAll("[data-disable-if]").forEach(function (el) {
        var checkbox = formField(form, el.dataset.disableIf);
        var off = !!(checkbox && checkbox.checked);
        el.disabled = off;
        if (off) {
            el.value = "";
        } else if (!el.value && el.dataset.defaultFrom) {
            var from = formField(form, el.dataset.defaultFrom);
            el.value = from ? from.value : "";
        }
    });
}

function syncCheckAll(list) {
    var all = list.querySelector("[data-check-all]");
    var boxes = list.querySelectorAll("input[type=checkbox]:not([data-check-all])");
    var checked = Array.prototype.filter.call(boxes, function (box) { return box.checked; }).length;
    if (all) {
        all.checked = boxes.length > 0 && checked === boxes.length;
        all.indeterminate = checked > 0 && checked < boxes.length;
    }
}

function initForms(root) {
    (root || document).querySelectorAll("form").forEach(applyConditions);
    (root || document).querySelectorAll("[data-checkbox-list]").forEach(syncCheckAll);
    if (window.feather) window.feather.replace();
}

document.addEventListener("change", function (e) {
    if (!e.target.closest) return;
    var list = e.target.closest("[data-checkbox-list]");
    if (list) {
        if (e.target.matches("[data-check-all]")) {
            list.querySelectorAll("input[type=checkbox]:not([data-check-all])").forEach(function (box) { box.checked = e.target.checked; });
        }
        syncCheckAll(list);
    }
    if (e.target.form) applyConditions(e.target.form);
});

document.addEventListener("DOMContentLoaded", function () {
    initForms(document);
});

// ------------------------------------------------------------------
// Copy: <button data-copy="#input-id"> copies the input's value (or the element's text) and shows a toast
// ------------------------------------------------------------------
document.addEventListener("click", function (e) {
    var button = e.target.closest && e.target.closest("[data-copy]");
    if (!button) return;
    e.preventDefault();
    var source = document.querySelector(button.dataset.copy);
    if (!source) return;
    var text = "value" in source ? source.value : source.textContent.trim();

    var done = function () { toast(t("copied")); };
    var fallback = function () {
        if (source.select) source.select();
        try {
            document.execCommand("copy") ? done() : toast(t("copy_failed"), "error");
        } catch (err) {
            toast(t("copy_failed"), "error");
        }
    };
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(done, fallback);
    } else {
        fallback();
    }
});

// ------------------------------------------------------------------
// Generate: <button data-generate-code="#input-id" data-length="8"> fills the input with random characters without
// look-alikes (no 0 O 1 I), like the referral codes. The server still checks that the code is free.
// ------------------------------------------------------------------
document.addEventListener("click", function (e) {
    var button = e.target.closest && e.target.closest("[data-generate-code]");
    if (!button) return;
    e.preventDefault();
    var input = document.querySelector(button.dataset.generateCode);
    if (!input) return;
    var chars = "23456789ABCDEFGHJKLMNPQRSTUVWXYZ";
    var length = parseInt(button.dataset.length, 10) || 8;
    var values = new Uint32Array(length);
    (window.crypto || window.msCrypto).getRandomValues(values);
    input.value = Array.prototype.map.call(values, function (n) { return chars.charAt(n % chars.length); }).join("");
    input.dispatchEvent(new Event("input", { bubbles: true }));
    input.focus();
});

// ------------------------------------------------------------------
// No spaces: <input data-no-spaces> — the space key does nothing and spaces in pasted / dropped text are removed
// (the server still validates the value).
// ------------------------------------------------------------------
document.addEventListener("keydown", function (e) {
    if (e.target.matches && e.target.matches("input[data-no-spaces]") && (e.key === " " || e.key === "Spacebar")) {
        e.preventDefault();
    }
});

document.addEventListener("input", function (e) {
    var input = e.target;
    if (!input.matches || !input.matches("input[data-no-spaces]") || !/\s/.test(input.value)) return;
    var caret = input.selectionStart;
    var before = input.value.slice(0, caret).replace(/\s+/g, "").length;
    input.value = input.value.replace(/\s+/g, "");
    try { input.setSelectionRange(before, before); } catch (err) {}
});
