/**
 * New order screen (ordermodule::account.create). Needs custom.js (toast, toastAfterRedirect) and #order-config (JSON).
 *  - uploads: drag & drop / click, several at once, one request per file with a progress bar; PDF pages counted in the
 *    browser with pdf.js (local copy, loaded on first use) and sent with the file; the server counts again
 *  - one spec card per uploaded file (paper type / size from the price matrix, B&W | Color buttons (only the available
 *    ones), copies, file extras, "Copy these specs to all" from 2 files); its bottom row: pages × copies = boards · price /
 *    board + the line total (both from the quote)
 *  - every change asks account.orders.quote for the summary (the browser never computes prices)
 *  - summary: the selections (destination, date / time, payment) from the form, totals with one Delivery line (+ "includes
 *    <extra> handling" sub-lines), coupon Apply / Remove
 *  - destination panels; delivery times before the lead time disabled (a disabled choice moves to the first allowed one);
 *    the date's hint shows it as "Thu, 10 Dec"
 *  - Confirm stays disabled until the form is complete; [data-missing] says the first missing thing
 *  - submit by fetch: 422 errors are shown at their fields (data-field = the error key, or its parent key), else at the top
 */
(function () {
    "use strict";

    var form = document.getElementById("order-form");
    if (!form) return;

    var config = JSON.parse(document.getElementById("order-config").textContent);
    var texts = config.texts;
    var options = config.options;
    var csrf = form.querySelector('input[name="_token"]').value;
    var uploadList = form.querySelector("[data-upload-list]");
    var specList = form.querySelector("[data-spec-list]");
    var template = document.getElementById("order-file-template");
    var fileInput = document.getElementById("order-file-input");
    var dropzone = form.querySelector("[data-dropzone]");
    var keyCounter = 0;
    var pendingUploads = 0;
    var quoteTimer = null;
    var quoteSeq = 0;

    document.body.classList.add("has-order-bar");

    /* ---------------- helpers ---------------- */

    function money(value) {
        var amount = Number(value || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        return texts.money.replace(":amount", amount);
    }

    function replace(text, values) {
        Object.keys(values || {}).forEach(function (name) { text = text.split(":" + name).join(values[name]); });
        return text;
    }

    // Laravel trans_choice lines: "{1} :count board|[2,*] :count boards"
    function choice(line, count, values) {
        var parts = line.split("|");
        var picked = parts[parts.length - 1];
        for (var i = 0; i < parts.length; i++) {
            var match = parts[i].match(/^\s*(\{(\d+)\}|\[(\d+),(\d+|\*)\])\s*(.*)$/);
            if (!match) continue;
            var exact = match[2] !== undefined && Number(match[2]) === count;
            var inRange = match[3] !== undefined && count >= Number(match[3]) && (match[4] === "*" || count <= Number(match[4]));
            if (exact || inRange) {
                picked = match[5];
                break;
            }
        }
        picked = picked.replace(/^\s*(\{\d+\}|\[\d+,(\d+|\*)\])\s*/, "");
        return replace(picked, Object.assign({ count: count }, values || {}));
    }

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    }

    function formatSize(bytes) {
        return bytes >= 1048576 ? (bytes / 1048576).toFixed(1) + " MB" : Math.max(1, Math.round(bytes / 1024)) + " KB";
    }

    function cards() {
        return Array.prototype.slice.call(specList.querySelectorAll("[data-file-key]"));
    }

    // the same icon as OrderFile::iconClass(): image -> ti-photo, else the PDF icon
    function fileIcon(name, mime) {
        return /^image\//.test(mime || "") || /\.(jpe?g|png)$/i.test(name || "") ? "ti-photo" : "ti-file-type-pdf";
    }

    // "Thu, 10 Dec" / "1:30 PM" in the page locale (dates from the date input are local days)
    function humanDate(value) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(value || "")) return "";
        var parts = value.split("-").map(Number);
        var date = new Date(parts[0], parts[1] - 1, parts[2]);
        var named = {};
        new Intl.DateTimeFormat(config.locale, { weekday: "short", day: "numeric", month: "short" }).formatToParts(date)
            .forEach(function (part) { named[part.type] = part.value; });
        return named.weekday + ", " + named.day + " " + named.month;
    }

    function humanTime(value) {
        var option = Array.prototype.find.call(timeSelect.options, function (item) { return item.value && item.value === value; });
        return option ? option.textContent.trim() : "";
    }

    function priceOf(typeId, sizeId, mode) {
        var cell = options.prices[typeId + "-" + sizeId];
        return cell ? cell[mode] : null;
    }

    /* ---------------- pdf.js page count ---------------- */

    var pdfjsPromise = null;
    function pdfjs() {
        if (!pdfjsPromise) {
            pdfjsPromise = import(config.urls.pdfjs).then(function (lib) {
                lib.GlobalWorkerOptions.workerSrc = config.urls.pdfjsWorker;
                return lib;
            });
        }
        return pdfjsPromise;
    }

    // the page count of a PDF in the browser (null when pdf.js can't read it: the server decides), images = 1
    function countPages(file) {
        var isPdf = file.type === "application/pdf" || /\.pdf$/i.test(file.name);
        if (!isPdf) return Promise.resolve(1);
        var url = URL.createObjectURL(file);
        return pdfjs()
            .then(function (lib) { return lib.getDocument({ url: url, isEvalSupported: false }).promise; })
            .then(function (doc) {
                var pages = doc.numPages;
                doc.destroy();
                return pages;
            })
            .catch(function () { return null; })
            .finally(function () { URL.revokeObjectURL(url); });
    }

    /* ---------------- uploads ---------------- */

    function uploadItem(file) {
        var item = el("li", "order-upload");
        var head = el("div", "order-upload__head");
        var icon = el("i", "ti " + fileIcon(file.name, file.type));
        icon.setAttribute("aria-hidden", "true");
        var name = el("span", "order-upload__name", file.name);
        var status = el("span", "order-upload__status");
        var cancel = el("button", "btn btn-link btn-sm text-danger p-0 order-upload__cancel");
        cancel.type = "button";
        cancel.innerHTML = '<i class="ti ti-x"></i>';
        cancel.setAttribute("aria-label", texts.remove);
        head.append(icon, name, status, cancel);
        var bar = el("div", "progress order-upload__progress");
        var fill = el("div", "progress-bar");
        fill.setAttribute("role", "progressbar");
        fill.style.width = "0%";
        bar.appendChild(fill);
        item.append(head, bar);
        uploadList.appendChild(item);

        var api = {
            onCancel: null,
            status: function (text) { status.textContent = text; },
            progress: function (percent) {
                fill.style.width = percent.toFixed(0) + "%";
                status.textContent = texts.uploading + " " + percent.toFixed(0) + "%";
            },
            fail: function (message) {
                item.classList.add("is-failed");
                bar.remove();
                status.textContent = message;
                cancel.onclick = function () { item.remove(); };
            },
            remove: function () { item.remove(); },
        };
        cancel.onclick = function () {
            if (api.onCancel) api.onCancel();
            item.remove();
        };
        return api;
    }

    function firstError(json) {
        var errors = json && json.errors;
        if (!errors) return null;
        var key = Object.keys(errors)[0];
        return key ? [].concat(errors[key])[0] : null;
    }

    function sendUpload(file, pages, item) {
        return new Promise(function (resolve, reject) {
            var xhr = new XMLHttpRequest();
            var data = new FormData();
            data.append("file", file);
            if (pages) data.append("pages", pages);
            xhr.open("POST", config.urls.upload);
            xhr.setRequestHeader("X-CSRF-TOKEN", csrf);
            xhr.setRequestHeader("X-Requested-With", "XMLHttpRequest");
            xhr.setRequestHeader("Accept", "application/json");
            xhr.upload.onprogress = function (e) {
                if (e.lengthComputable) item.progress((e.loaded / e.total) * 100);
            };
            xhr.onload = function () {
                var json = {};
                try { json = JSON.parse(xhr.responseText); } catch (e) {}
                if (xhr.status === 200) return resolve(json);
                if (xhr.status === 401 || xhr.status === 419) {
                    window.location.reload();
                    return reject(null);
                }
                if (xhr.status === 413) return reject(texts.size);
                reject(firstError(json) || (xhr.status < 500 && json.message) || texts.failed);
            };
            xhr.onerror = function () { reject(texts.connection); };
            xhr.onabort = function () { reject(null); };
            item.onCancel = function () { xhr.abort(); };
            xhr.send(data);
        });
    }

    function addFiles(fileList) {
        Array.prototype.forEach.call(fileList, function (file) {
            if (cards().length + pendingUploads >= config.maxFiles) {
                toast(texts.tooManyFiles, "error");
                return;
            }
            var item = uploadItem(file);
            var extension = (file.name.split(".").pop() || "").toLowerCase();
            if (["pdf", "jpg", "jpeg", "png"].indexOf(extension) < 0) return item.fail(texts.type);
            if (file.size > config.maxFileMb * 1048576) return item.fail(texts.size);

            pendingUploads++;
            updateConfirm();
            item.status(texts.counting);
            countPages(file)
                .then(function (pages) {
                    item.status(texts.uploading);
                    return sendUpload(file, pages, item);
                })
                .then(function (upload) {
                    item.remove();
                    addCard(upload, file.type);
                })
                .catch(function (message) {
                    if (message) item.fail(message);
                })
                .finally(function () {
                    pendingUploads--;
                    updateConfirm();
                });
        });
    }

    fileInput.addEventListener("change", function () {
        addFiles(fileInput.files);
        fileInput.value = "";
    });
    ["dragenter", "dragover"].forEach(function (name) {
        dropzone.addEventListener(name, function (e) {
            e.preventDefault();
            dropzone.classList.add("is-over");
        });
    });
    ["dragleave", "drop"].forEach(function (name) {
        dropzone.addEventListener(name, function (e) {
            e.preventDefault();
            dropzone.classList.remove("is-over");
        });
    });
    dropzone.addEventListener("drop", function (e) {
        if (e.dataTransfer && e.dataTransfer.files.length) addFiles(e.dataTransfer.files);
    });

    /* ---------------- spec cards ---------------- */

    function fillSelect(select, items, selected, disabled) {
        select.innerHTML = "";
        var empty = el("option", "", texts.select);
        empty.value = "";
        select.appendChild(empty);
        items.forEach(function (item) {
            var option = el("option", "", item.name);
            option.value = item.id;
            option.disabled = !!(disabled && disabled(item));
            select.appendChild(option);
        });
        var keep = items.some(function (item) { return String(item.id) === String(selected) && !(disabled && disabled(item)); });
        select.value = keep ? String(selected) : "";
        var enabled = items.filter(function (item) { return !(disabled && disabled(item)); });
        if (!select.value && enabled.length === 1) select.value = String(enabled[0].id);
    }

    function spec(card, name) {
        return card.querySelector('[data-spec="' + name + '"]');
    }

    function colorInputs(card) {
        return Array.prototype.slice.call(card.querySelectorAll("[data-color-mode]"));
    }

    function colorOf(card) {
        var checked = card.querySelector("[data-color-mode]:checked");
        return checked ? checked.value : "";
    }

    function setColor(card, value) {
        colorInputs(card).forEach(function (input) { input.checked = input.value === value; });
    }

    // "6 pages × 1 copy = 6 boards · 375.00 EGP / board" (the price once the quote gave it)
    function boardsText(card) {
        var pages = Number(card.dataset.pages);
        var copies = Math.max(1, parseInt(spec(card, "copies").value, 10) || 1);
        var line = replace(texts.lineBoards, { pages: choice(texts.pages, pages), copies: choice(texts.copies, copies), boards: choice(texts.boards, pages * copies) });
        return card.dataset.unit ? line + " · " + replace(texts.perBoard, { price: money(card.dataset.unit) }) : line;
    }

    // the size / color choices follow the price matrix of the chosen type (and size): unavailable colors are hidden,
    // a single available one is chosen; the boards line follows pages x copies
    function refreshCard(card) {
        var type = spec(card, "paper_type_id");
        var size = spec(card, "paper_size_id");
        fillSelect(type, options.types, type.value);
        fillSelect(size, options.sizes, size.value, function (item) {
            return type.value && !options.prices[type.value + "-" + item.id];
        });
        var available = colorInputs(card).filter(function (input) {
            var on = !(type.value && size.value) || priceOf(type.value, size.value, input.value) !== null;
            input.disabled = !on;
            input.nextElementSibling.hidden = !on;
            if (!on) input.checked = false;
            return on;
        });
        if (!colorOf(card) && available.length === 1) available[0].checked = true;
        // the shown price / board is the quote's, for these specs only
        if (card.dataset.specs !== [type.value, size.value, colorOf(card)].join("-")) delete card.dataset.unit;
        card.querySelector("[data-file-boards]").textContent = boardsText(card);
    }

    function cardComplete(card) {
        var type = spec(card, "paper_type_id").value;
        var size = spec(card, "paper_size_id").value;
        var color = colorOf(card);
        return !!(type && size && color) && priceOf(type, size, color) !== null;
    }

    function addCard(upload, mimeType) {
        var key = String(++keyCounter);
        var holder = document.createElement("div");
        holder.innerHTML = template.innerHTML.split("__KEY__").join(key).trim();
        var card = holder.firstElementChild;
        card.dataset.uuid = upload.uuid;
        card.dataset.pages = upload.pages;
        card.querySelector("[data-file-uuid]").value = upload.uuid;
        card.querySelector("[data-file-icon]").className = "ti " + fileIcon(upload.name, mimeType);
        var name = card.querySelector("[data-file-name]");
        name.textContent = upload.name + " ";
        name.appendChild(el("span", "order-file__meta", "· " + choice(texts.pages, upload.pages) + " · " + formatSize(upload.size)));

        // a new file starts with the specs of the last one
        var last = cards().pop();
        specList.appendChild(card);
        if (last) copySpecs(last, card);
        else refreshCard(card);
        updateCards();
        scheduleQuote();
    }

    function copySpecs(from, to) {
        ["paper_type_id", "paper_size_id"].forEach(function (name) {
            var target = spec(to, name);
            var value = spec(from, name).value;
            if (!target.querySelector('option[value="' + value + '"]')) {
                target.appendChild(el("option", "", value)).value = value;   // refreshCard rebuilds the list right after
            }
            target.value = value;
            refreshCard(to);
        });
        setColor(to, colorOf(from));
        spec(to, "copies").value = spec(from, "copies").value;
        var checked = Array.prototype.map.call(from.querySelectorAll("[data-spec-extra]:checked"), function (box) { return box.value; });
        to.querySelectorAll("[data-spec-extra]").forEach(function (box) { box.checked = checked.indexOf(box.value) >= 0; });
        refreshCard(to);
    }

    // "Print specs · 2 files", the empty text, "Copy these specs to all" from 2 files
    function updateCards() {
        var all = cards();
        form.querySelector("[data-specs-empty]").hidden = all.length > 0;
        var count = form.querySelector("[data-specs-count]");
        count.hidden = all.length === 0;
        count.textContent = all.length ? "· " + choice(texts.files, all.length) : "";
        all.forEach(function (card) { card.querySelector("[data-apply-all]").hidden = all.length < 2; });
        updateConfirm();
    }

    specList.addEventListener("change", function (e) {
        var card = e.target.closest("[data-file-key]");
        if (card && e.target.matches("[data-spec], [data-color-mode]")) refreshCard(card);
    });
    specList.addEventListener("input", function (e) {
        var card = e.target.closest("[data-file-key]");
        if (card && e.target.matches('[data-spec="copies"]')) refreshCard(card);
    });
    specList.addEventListener("click", function (e) {
        var card = e.target.closest("[data-file-key]");
        if (!card) return;
        if (e.target.closest("[data-apply-all]")) {
            cards().forEach(function (other) { if (other !== card) copySpecs(card, other); });
            toast(texts.applied);
            scheduleQuote();
        }
        if (e.target.closest("[data-file-remove]")) {
            fetch(config.urls.uploadDelete.replace("__UUID__", card.dataset.uuid), {
                method: "DELETE",
                headers: { "X-CSRF-TOKEN": csrf, "X-Requested-With": "XMLHttpRequest", Accept: "application/json" },
            }).catch(function () {});
            card.remove();
            updateCards();
            scheduleQuote();
        }
    });

    /* ---------------- delivery ---------------- */

    function destination() {
        var checked = form.querySelector('input[name="destination_type"]:checked');
        return checked ? checked.value : "";
    }

    function refreshDestination() {
        var current = destination();
        form.querySelectorAll("[data-destination-panel]").forEach(function (panel) {
            var on = panel.dataset.destinationPanel === current;
            panel.hidden = !on;
            panel.querySelectorAll("input, select, textarea").forEach(function (input) { input.disabled = !on; });
        });
    }

    // times before the earliest allowed one (now + lead hours) are disabled on that day; a disabled choice moves to the
    // first allowed time of the day; the date's hint shows the day as "Thu, 10 Dec"
    var dateInput = form.querySelector('[name="delivery_date"]');
    var timeSelect = form.querySelector('[name="delivery_time"]');
    var dateHint = dateInput.closest("[data-field]").querySelector(".form-text");
    function refreshTimes() {
        var earliest = config.earliest.split(" ");
        Array.prototype.forEach.call(timeSelect.options, function (option) {
            if (!option.value) return;
            option.disabled = dateInput.value < earliest[0] || (dateInput.value === earliest[0] && option.value < earliest[1]);
        });
        var selected = timeSelect.selectedOptions[0];
        if (selected && selected.disabled) {
            var first = Array.prototype.find.call(timeSelect.options, function (option) { return option.value && !option.disabled; });
            timeSelect.value = first ? first.value : "";
        }
        if (dateHint) dateHint.textContent = humanDate(dateInput.value);
    }

    form.addEventListener("change", function (e) {
        if (e.target.name === "destination_type") refreshDestination();
        if (e.target === dateInput) refreshTimes();
    });

    /* ---------------- selections (summary) + Confirm gate ---------------- */

    function checkedTitle(name) {
        var checked = form.querySelector('input[name="' + name + '"]:checked');
        var title = checked && form.querySelector('label[for="' + checked.id + '"] .choice-card__title');
        return title ? title.textContent.trim() : "";
    }

    function field(name) {
        return form.querySelector('[name="' + name + '"]');
    }

    function renderPicks() {
        var s = texts.summary;
        var where = "";
        if (destination() === "pickup_point") {
            var point = checkedTitle("pickup_point_id");
            where = point ? replace(texts.pickupAt, { name: point }) : "";
        } else if (destination() === "address") {
            var zone = field("address[zone_id]");
            var street = field("address[street]").value.trim();
            where = zone.value ? zone.selectedOptions[0].textContent.trim() + (street ? " · " + street : "") : "";
        }
        var when = dateInput.value && timeSelect.value ? humanDate(dateInput.value) + " · " + humanTime(timeSelect.value) : "";
        var picks = { destination: where, when: when, payment: checkedTitle("payment_method") };
        Object.keys(picks).forEach(function (key) {
            var node = form.querySelector('[data-pick="' + key + '"]');
            node.textContent = picks[key] || s.not_chosen;
            node.classList.toggle("is-empty", !picks[key]);
        });
    }

    // the first thing the order still needs (null = ready)
    function missing() {
        var m = texts.summary.missing;
        if (pendingUploads > 0) return m.uploading;
        var all = cards();
        if (!all.length) return m.files;
        if (!all.every(cardComplete)) return m.specs;
        var type = destination();
        if (!type) return m.destination;
        if (type === "pickup_point" && !form.querySelector('input[name="pickup_point_id"]:checked')) return m.pickup_point;
        if (type === "address" && (!field("address[zone_id]").value || !field("address[street]").value.trim())) return m.address;
        if (!dateInput.value || !timeSelect.value) return m.time;
        if (!field("recipient_name").value.trim() || !field("recipient_phone").value.trim()) return m.recipient;
        return null;
    }

    function updateConfirm() {
        var reason = missing();
        form.querySelectorAll("[data-submit]").forEach(function (button) { button.disabled = !!reason || submitting; });
        form.querySelectorAll("[data-missing]").forEach(function (node) {
            node.textContent = reason || "";
            node.hidden = !reason;
        });
        renderPicks();
    }

    form.addEventListener("change", updateConfirm);
    form.addEventListener("input", updateConfirm);

    /* ---------------- coupon ---------------- */

    var couponValue = form.querySelector("[data-coupon-value]");
    var couponInput = form.querySelector("[data-coupon-input]");
    var couponError = form.querySelector("[data-coupon-error]");

    form.querySelector("[data-coupon-apply]").addEventListener("click", function () {
        var code = couponInput.value.trim().toUpperCase();
        if (!code) return;
        couponValue.value = code;
        quote(true);
    });
    couponInput.addEventListener("keydown", function (e) {
        if (e.key === "Enter") {
            e.preventDefault();
            form.querySelector("[data-coupon-apply]").click();
        }
    });
    form.querySelector("[data-coupon-remove]").addEventListener("click", function () {
        couponValue.value = "";
        couponInput.value = "";
        quote();
    });

    function renderCoupon(coupon, announce) {
        var applied = coupon && coupon.applied;
        form.querySelector("[data-coupon-entry]").hidden = !!applied;
        form.querySelector("[data-coupon-applied]").hidden = !applied;
        couponError.hidden = !(coupon && coupon.error);
        couponError.textContent = (coupon && coupon.error) || "";
        if (applied) {
            var label = replace(texts.couponApplied, { code: coupon.code });
            form.querySelector("[data-coupon-label]").textContent = label;
            if (announce) toast(label);
        } else if (coupon && coupon.error) {
            couponValue.value = "";   // not applied: the order is placed without it
        }
    }

    /* ---------------- summary (account.orders.quote) ---------------- */

    function scheduleQuote() {
        clearTimeout(quoteTimer);
        quoteTimer = setTimeout(quote, 350);
    }

    function quote(announceCoupon) {
        clearTimeout(quoteTimer);
        var seq = ++quoteSeq;
        var data = new FormData(form);
        fetch(config.urls.quote, {
            method: "POST",
            body: data,
            headers: { "X-Requested-With": "XMLHttpRequest", Accept: "application/json" },
        })
            .then(function (response) {
                if (response.status === 401 || response.status === 419) {
                    window.location.reload();
                    return null;
                }
                return response.ok ? response.json() : null;
            })
            .then(function (result) {
                if (result && seq === quoteSeq) renderSummary(result, announceCoupon === true);
            })
            .catch(function () {});
    }

    // one totals row; subs = small lines under the label
    function row(list, label, value, className, subs) {
        var line = el("div", className || "");
        var term = el("dt", "", label);
        (subs || []).forEach(function (text) { term.appendChild(el("span", "order-totals__sub", text)); });
        line.append(term, el("dd", "", value));
        list.appendChild(line);
    }

    function renderSummary(q, announceCoupon) {
        var s = texts.summary;
        var fileCount = Object.keys(q.lines).length;

        form.querySelectorAll("[data-summary-rows]").forEach(function (box) {
            box.innerHTML = "";
            if (!fileCount) {
                box.appendChild(el("p", "text-muted small mb-0", form.querySelector("[data-specs-empty]").textContent));
                return;
            }
            var list = el("dl", "order-totals");
            row(list, s.files, choice(texts.files, fileCount) + " · " + choice(texts.boards, q.boards));
            row(list, s.printing, money(q.print_subtotal));
            if (q.extras_subtotal > 0) row(list, s.extras, money(q.extras_subtotal));
            if (q.discount_amount > 0) {
                // "Discount" with its source under it (Coupon CODE / Friend's code)
                var source = q.discount_source === "coupon" ? replace(s.discount_coupon, { code: q.coupon.code }) : s.discount_referral;
                row(list, s.discount, "− " + money(q.discount_amount), "order-totals__discount", [source]);
            }
            if (q.destination.type) {
                // one Delivery line (destination + extras delivery), "includes <extra> handling X" under it
                row(list, s.delivery, q.delivery_total > 0 ? money(q.delivery_total) : texts.free, "", (q.delivery_extras || []).map(function (extra) {
                    return replace(s.delivery_includes, { name: extra.name, amount: money(extra.fee) });
                }));
            }
            row(list, s.total, money(q.total), "order-totals__total");
            box.appendChild(list);
        });

        var messages = form.querySelector("[data-summary-messages]");
        messages.innerHTML = "";
        (q.messages || []).forEach(function (message) {
            messages.appendChild(el("div", "alert alert-info py-2 px-3 small mb-0 mt-2", message));
        });

        form.querySelectorAll("[data-total]").forEach(function (node) { node.textContent = money(q.total); });
        Object.keys(q.lines).forEach(function (key) {
            var card = specList.querySelector('[data-file-key="' + key + '"]');
            if (!card) return;
            var line = q.lines[key];
            card.querySelector("[data-file-price]").textContent = line.complete ? money(line.line_total) : "";
            // keep the quote's price / board only while the card still has the specs it was quoted for
            var specsNow = [spec(card, "paper_type_id").value, spec(card, "paper_size_id").value, colorOf(card)].join("-");
            var quoted = [line.paper_type_id || "", line.paper_size_id || "", line.color_mode || ""].join("-");
            if (line.complete && specsNow === quoted) {
                card.dataset.unit = line.unit_price;
                card.dataset.specs = quoted;
            } else {
                delete card.dataset.unit;
            }
            card.querySelector("[data-file-boards]").textContent = boardsText(card);
        });
        renderCoupon(q.coupon, announceCoupon);
    }

    form.addEventListener("change", function (e) {
        if (e.target === couponInput || e.target === fileInput) return;
        scheduleQuote();
    });
    form.addEventListener("input", function (e) {
        if (e.target.matches('[data-spec="copies"]')) scheduleQuote();
    });

    /* ---------------- phones: bottom bar ---------------- */

    var barToggle = form.querySelector("[data-bar-toggle]");
    barToggle.addEventListener("click", function () {
        var details = form.querySelector("[data-bar-details]");
        details.hidden = !details.hidden;
        barToggle.setAttribute("aria-expanded", String(!details.hidden));
        barToggle.classList.toggle("is-open", !details.hidden);
    });

    /* ---------------- submit ---------------- */

    function clearErrors() {
        form.querySelectorAll("[data-ajax-error]").forEach(function (node) { node.remove(); });
        form.querySelectorAll(".is-invalid").forEach(function (node) { node.classList.remove("is-invalid"); });
    }

    // the box of an error key: data-field = the key (dots or brackets), else its parent key ("files.3.extras.0" -> "files.3.extras" ...)
    function errorBox(key) {
        var parts = key.split(".");
        while (parts.length) {
            var dotted = parts.join(".");
            var bracket = parts[0] + parts.slice(1).map(function (part) { return "[" + part + "]"; }).join("");
            var box = form.querySelector('[data-field="' + dotted + '"]') || form.querySelector('[data-field="' + bracket + '"]');
            if (box && !box.closest("[hidden]")) return box;
            parts.pop();
        }
        return null;
    }

    function showErrors(errors) {
        var summary = [];
        Object.keys(errors).forEach(function (key) {
            var box = errorBox(key);
            [].concat(errors[key]).forEach(function (message) {
                if (!box) return summary.push(message);
                box.querySelectorAll("input:not([type=hidden]):not([type=checkbox]):not([type=radio]), select, textarea").forEach(function (input) {
                    input.classList.add("is-invalid");
                });
                var note = el("div", "invalid-feedback d-block", message);
                note.dataset.ajaxError = "";
                box.appendChild(note);
            });
        });
        if (summary.length) {
            var alert = el("div", "alert alert-danger");
            alert.dataset.ajaxError = "";
            alert.setAttribute("role", "alert");
            summary.forEach(function (text) { alert.appendChild(el("div", "", text)); });
            form.querySelector("[data-form-errors]").appendChild(alert);
        }
        var first = form.querySelector("[data-ajax-error]");
        if (first) first.scrollIntoView({ block: "center", behavior: "smooth" });
    }

    var submitting = false;

    form.addEventListener("submit", function (e) {
        e.preventDefault();
        if (submitting || missing()) return;   // Enter in a field while the form is not complete
        submitting = true;
        var buttons = form.querySelectorAll("[data-submit]");
        buttons.forEach(function (button) { button.disabled = true; });
        clearErrors();
        fetch(form.getAttribute("action"), {
            method: "POST",
            body: new FormData(form),
            headers: { "X-Requested-With": "XMLHttpRequest", Accept: "application/json" },
        })
            .then(function (response) {
                return response.json().catch(function () { return {}; }).then(function (json) { return { status: response.status, json: json }; });
            })
            .then(function (result) {
                if (result.status === 401 || result.status === 419) return window.location.reload();
                if (result.status === 422) {
                    if (result.json.errors) showErrors(result.json.errors);
                    else toast(result.json.message || texts.checkData, "error");
                    return;
                }
                if (result.status >= 400 || !result.json.redirect) return toast(texts.failed, "error");
                toastAfterRedirect(result.json.message);
                window.location.href = result.json.redirect;
            })
            .catch(function () { toast(texts.connection, "error"); })
            .finally(function () {
                submitting = false;
                updateConfirm();
            });
    });

    /* ---------------- start ---------------- */

    refreshDestination();
    refreshTimes();
    updateCards();
    quote();
})();
