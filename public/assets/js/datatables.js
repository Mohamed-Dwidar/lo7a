/*
 * Server side DataTables for every list (yajra/laravel-datatables on the server).
 * Loaded by layoutmodule::partials.datatable-assets (after jQuery + DataTables 2 + its Bootstrap 5 styling).
 * Ported from the STRUCTURE reference (Pivot); texts from t() (custom.js, lang/{locale}/js.php), icons = the template's (feather / tabler).
 *
 * <table class="data-table" data-datatable data-url="{{ route(...) }}" data-filters="#my-filters"
 *        data-order='[[1, "asc"]]' data-empty="No items found.">
 *   <thead><tr>
 *     <th data-data="name_html" data-name="name">Name</th>          (data-name = column used to order)
 *     <th data-data="actions" data-orderable="false"></th>
 *     <th data-data="created_at" data-class="whitespace-nowrap">Added</th>
 *     <th data-data="active_html" data-fit>Active</th>   (data-fit = as narrow as its content, never stretched: the active switch)
 *   </tr></thead>
 * </table>
 *
 * The filters form (optional):
 *   - input[name=search]                -> DataTables search, while typing (Enter = now)
 *   - any other select / input          -> sent with the request, applied on change
 *   - [data-filter-tab][data-name][data-value] buttons -> set the hidden input with that name (status tabs)
 *   - [data-clear-button] (type=reset)  -> clears everything, disabled when nothing is applied, [data-count] badge
 *   - [data-initial="value"] on a filter -> its value when the list opens (e.g. from the URL), Clear still empties it
 *   - [data-filter-tab][data-default-tab] -> the tab the list normally opens on (the page renders its value and .active): Clear goes
 *     back to it, and it is not counted as a filter (without one, the default is the tab with an empty value)
 *   - button[data-filters-panel][data-bs-target="#panel"] with a [data-panel-count] badge -> the number of filters applied inside that
 *     collapsed panel (the CSS hides the badge while the panel is open)
 *   - [data-filter-tab][data-initial-tab] -> that tab chosen when the list opens (Clear goes back to the default tab)
 *   - <th data-visible-if="field"> -> the column is shown only while that filter has a value (e.g. the reservations Renewal column)
 *   - input[type=hidden][data-filter-keep] (+ its [data-filter-tab] buttons) -> a view choice, not a filter: sent, but not counted
 *     by Clear and not reset by it (the Income report's Group by buttons)
 *
 * Drag and drop order (SortableJS, layoutmodule::partials.datatable-assets with ['reorder' => true]):
 *   <table ... data-reorder="{{ route('admin.x.reorder') }}">  +  a first column <th data-reorder-handle></th>
 *   - drag a row by its handle (mouse or touch) -> PATCH {ids: [the page's row ids in their new order]}, answer {message}
 *   - only while no column order is chosen (the handles hide; click the header until its arrow is gone to get them back)
 *   - a failed save loads the page again (rows back in place)
 *
 * Clickable rows: <table ... data-row-link> -> a click anywhere on a row follows the a[data-row-link] inside it (Ctrl / Cmd / middle
 *   click = a new tab); links, buttons and inputs of the row keep working, selecting text doesn't open it.
 *
 * Each row has id="row-{id}" (DT_RowId from the server). window.dataTables is used by the ajax forms (custom.js)
 * to update / remove one row without reloading the page.
 */
(function (jq) {
    // no browser alert() when the server fails, the table shows a message instead
    jq.fn.dataTable.ext.errMode = 'none';

    // [{ table, filterValues }] of the page
    var lists = [];

    function rowOf(id) {
        var tr = document.getElementById('row-' + id);
        if (!tr) {
            return null;
        }
        var list = lists.find(function (item) { return item.table.table().node().contains(tr); });
        return list ? { tr: tr, list: list } : null;
    }

    function icons() {
        if (window.feather) window.feather.replace();
    }

    // DataTables 2.0.0 keeps "Loading..." in an empty server side table after its first answer (it reads iDraw <= 1 as
    // "not loaded yet"): once an answer is in (settings.json), show "no data" (nothing at all) or "no matching results" (filtered)
    function emptyMessage(settings) {
        var cell = settings.nTBody && settings.nTBody.querySelector('td.dt-empty');
        if (!cell || !settings.json) return;
        var language = settings.oLanguage;
        cell.innerHTML = Number(settings.json.recordsTotal) === 0 ? language.sEmptyTable : language.sZeroRecords;
    }

    // "Showing 1 to 9 of 9 entries" after removing a row (the server sends the counts only on a draw,
    // row().remove() lowers the filtered count, the total is lowered here when the record was deleted)
    function refreshInfo(table, deleted) {
        var settings = table.settings()[0];
        if (deleted) {
            settings._iRecordsTotal = Math.max(0, settings._iRecordsTotal - 1);
        }
        var info = table.page.info();
        var rows = table.table().body().querySelectorAll('tr').length;
        var text = t('table.info').replace('_START_', info.start + 1).replace('_END_', info.start + rows).replace('_TOTAL_', info.recordsDisplay);
        if (info.recordsDisplay !== info.recordsTotal) {
            text += ' ' + t('table.info_filtered').replace('_MAX_', info.recordsTotal);
        }
        var infoEl = table.table().container().querySelector('.dt-info');
        if (infoEl) {
            infoEl.textContent = text;
        }
    }

    window.dataTables = {
        has: function (id) {
            return !!rowOf(id);
        },
        // the filters of the list that shows the row, sent with the form so the server knows if the row still matches
        filters: function (id) {
            var row = rowOf(id);
            return row ? row.list.filterValues() : {};
        },
        // data = the same columns as the list (from the server), null = remove the row
        // (deleted, or it does not match the list filters any more)
        update: function (id, data, deleted) {
            var row = rowOf(id);
            if (!row) {
                return false;
            }
            if (!data) {
                return this.remove(id, deleted);
            }
            row.list.table.row(row.tr).data(data);
            icons();
            row.tr.classList.remove('row-flash');
            void row.tr.offsetWidth;
            row.tr.classList.add('row-flash');
            return true;
        },
        remove: function (id, deleted) {
            var row = rowOf(id);
            if (!row) {
                return false;
            }
            var table = row.list.table;
            row.tr.classList.add('row-removing');
            setTimeout(function () {
                table.row(row.tr).remove();
                row.tr.remove();
                if (!table.table().body().querySelector('tr')) {
                    table.draw(false);   // the page is empty now: load it again (previous page / "no data")
                } else {
                    refreshInfo(table, deleted);
                }
            }, 300);
            return true;
        },
        // reload the rows of every list on the page (after adding), keeps the current page
        reload: function () {
            lists.forEach(function (list) { list.table.draw(false); });
            return lists.length > 0;
        },
    };

    // drag and drop order of the rows (data-reorder), see the top of this file
    function initReorder(tableEl, table) {
        if (!window.Sortable) {
            console.error('datatables.js: data-reorder needs Sortable.min.js');
            return;
        }
        var handleIndex = Array.prototype.findIndex.call(tableEl.querySelectorAll('thead th'), function (th) { return th.hasAttribute('data-reorder-handle'); });
        var body = table.table().body();
        var sortable = window.Sortable.create(body, {
            handle: '.reorder-handle',
            draggable: 'tr[id^="row-"]',
            animation: 150,
            ghostClass: 'reorder-ghost',
            chosenClass: 'reorder-chosen',
            forceFallback: true,   // the same drag on mouse and touch (no native HTML5 drag image)
            fallbackOnBody: true,
            onEnd: function (e) {
                if (e.oldIndex === e.newIndex) return;
                var ids = Array.prototype.map.call(body.querySelectorAll('tr[id^="row-"]'), function (tr) { return tr.id.replace('row-', ''); });
                save(ids);
            },
        });

        function save(ids) {
            sortable.option('disabled', true);
            var token = document.querySelector('meta[name="csrf-token"]');
            fetch(tableEl.dataset.reorder, {
                method: 'PATCH',
                body: JSON.stringify({ ids: ids }),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': token ? token.content : '',
                },
            })
                .then(function (response) {
                    if (response.status === 401 || response.status === 419) {
                        window.location.reload();
                        throw null;
                    }
                    return response.json().catch(function () { return {}; }).then(function (json) {
                        if (!response.ok) throw json;
                        toast(json.message);
                    });
                })
                .catch(function (json) {
                    if (json === null) return;
                    toast((json && json.message) || t('error'), 'error');
                    table.draw(false);   // rows back to the saved order
                })
                .finally(function () {
                    sortable.option('disabled', false);
                });
        }

        // a column order is chosen: the saved order is not what is shown, so no dragging
        function sync() {
            // DataTables 2: the 3rd header click leaves [[column, ""]] (no direction) = no column order
            var free = table.order().every(function (item) { return !item[1]; });
            sortable.option('disabled', !free);
            if (handleIndex >= 0) {
                table.column(handleIndex).visible(free, false);
            }
        }
        table.on('order', sync);
        sync();
    }

    // a click anywhere on a row opens its a[data-row-link] (data-row-link on the table)
    function initRowLinks(tableEl) {
        function open(e) {
            if (e.defaultPrevented || e.button > 1 || e.target.closest('a, button, input, select, textarea, label, [data-bs-toggle]')) return;
            var row = e.target.closest('tbody tr');
            var link = row && row.querySelector('a[data-row-link]');
            if (!link || String(window.getSelection())) return;
            if (e.button === 1 || e.ctrlKey || e.metaKey || e.shiftKey) {
                window.open(link.href, '_blank', 'noopener');
            } else {
                window.location.href = link.href;
            }
        }
        tableEl.addEventListener('click', open);
        tableEl.addEventListener('auxclick', open);
    }

    // form[data-url-filters]: the list opens with the filters of its address, e.g. ?status=active&late=1 (names and values of the
    // form's own fields; ?status= picks the tab with the empty value). Anything unknown is ignored; Clear removes them.
    function urlFilters(form) {
        new URLSearchParams(window.location.search).forEach(function (value, name) {
            var field = form.elements.namedItem(name);
            if (!field || !field.tagName || field.type === 'checkbox') return;
            if (field.type === 'hidden') {
                var tabs = Array.prototype.filter.call(form.querySelectorAll('[data-filter-tab]'), function (tab) { return tab.dataset.name === name; });
                if (!tabs.some(function (tab) { return tab.dataset.value === value; })) return;
                field.value = value;
                tabs.forEach(function (tab) { tab.classList.toggle('active', tab.dataset.value === value); });
                return;
            }
            field.value = value;
            if (field.tagName === 'SELECT' && field.selectedIndex < 0) field.selectedIndex = 0;
        });
    }

    function initDataTable(tableEl) {
        var form = tableEl.dataset.filters ? document.querySelector(tableEl.dataset.filters) : null;
        var searchInput = form ? form.querySelector('[name=search]') : null;
        var clearButton = form ? form.querySelector('[data-clear-button]') : null;
        // a filter chosen when the list opens (not "selected" in the HTML: the form reset of Clear would bring it back)
        if (form) {
            form.querySelectorAll('[data-initial]').forEach(function (el) { el.value = el.dataset.initial; });
            form.querySelectorAll('[data-filter-tab][data-initial-tab]').forEach(function (tab) {
                form.querySelector('input[type=hidden][name="' + tab.dataset.name + '"]').value = tab.dataset.value;
                form.querySelectorAll('[data-filter-tab][data-name="' + tab.dataset.name + '"]').forEach(function (other) {
                    other.classList.toggle('active', other === tab);
                });
            });
            if (form.hasAttribute('data-url-filters')) {
                urlFilters(form);
            }
        }

        var columns = Array.prototype.map.call(tableEl.querySelectorAll('thead th'), function (th) {
            if (th.hasAttribute('data-reorder-handle')) {
                return {
                    data: null,
                    orderable: false,
                    searchable: false,
                    className: 'align-middle reorder-cell',
                    render: function () {
                        return '<span class="reorder-handle" role="button" tabindex="-1" title="' + t('table.drag') + '" aria-label="' + t('table.drag') + '"><i class="ti ti-grip-vertical"></i></span>';
                    },
                };
            }
            return {
                data: th.dataset.data,
                name: th.dataset.name || th.dataset.data,
                orderable: th.dataset.orderable !== 'false' && !!th.dataset.name,
                searchable: false,
                className: (th.dataset.class || 'align-middle') + (th.hasAttribute('data-fit') ? ' col-fit' : ''),
                width: th.hasAttribute('data-fit') ? '1%' : undefined,
                visible: !th.dataset.visibleIf || !!(form && form.querySelector('[name="' + th.dataset.visibleIf + '"]') && form.querySelector('[name="' + th.dataset.visibleIf + '"]').value),
            };
        });
        // th[data-visible-if]: shown while its filter has a value (no redraw: the next draw follows the change); read once here,
        // DataTables takes a hidden column's th out of the page
        var visibleIf = Array.prototype.map.call(tableEl.querySelectorAll('thead th'), function (th) { return th.dataset.visibleIf || ''; });
        function columnsVisibility() {
            if (!form) return;
            visibleIf.forEach(function (name, index) {
                if (!name) return;
                var field = form.querySelector('[name="' + name + '"]');
                table.column(index).visible(!!(field && field.value), false);
            });
        }

        // the filters to send (all named fields except the search box)
        function filterValues() {
            var values = {};
            if (form) {
                Array.prototype.forEach.call(form.elements, function (el) {
                    if (el.name && el.name !== 'search' && el.type !== 'submit' && el.type !== 'reset' && el.type !== 'button') {
                        // a checkbox filter (2026-11-06, reports "Include future"): its value only while ticked
                        values[el.name] = el.type === 'checkbox' ? (el.checked ? el.value : '') : el.value;
                    }
                });
            }
            return values;
        }

        var table = jq(tableEl).DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: tableEl.dataset.url,
                data: function (d) {
                    Object.assign(d, filterValues());
                },
            },
            columns: columns,
            order: tableEl.dataset.order ? JSON.parse(tableEl.dataset.order) : [],
            pageLength: Number(tableEl.dataset.pageLength || 15),
            lengthMenu: [10, 15, 25, 50, 100],
            search: { search: searchInput ? searchInput.value : '' },
            layout: { topStart: null, topEnd: null, bottomStart: ['pageLength', 'info'], bottomEnd: 'paging' },
            language: {
                emptyTable: tableEl.dataset.empty || t('table.empty'),
                zeroRecords: t('table.zero'),
                loadingRecords: t('table.loading'),
                processing: '<span class="spinner-border spinner-border-sm"></span> ' + t('table.loading'),
                lengthMenu: t('table.length'),
                info: t('table.info'),
                infoEmpty: t('table.info_empty'),
                infoFiltered: t('table.info_filtered'),
                paginate: { first: t('table.first'), last: t('table.last'), next: t('table.next'), previous: t('table.previous') },
            },
            drawCallback: function (settings) {
                icons();
                emptyMessage(settings);
                // no rows: no page length / info / paging under the message (custom.css)
                settings.nTableWrapper.classList.toggle('dt-no-rows', settings.fnRecordsDisplay() === 0);
            },
        });

        if (tableEl.dataset.reorder) {
            initReorder(tableEl, table);
        }

        if (tableEl.hasAttribute('data-row-link')) {
            initRowLinks(tableEl);
        }

        lists.push({
            table: table,
            filterValues: function () {
                return Object.assign({ search: searchInput ? searchInput.value.trim() : '' }, filterValues());
            },
        });

        // counts sent with the rows (json "counts": {name: n}) → [data-counter="name"] (e.g. the reservations Today tab)
        // html sent with the rows (json "html": {name: html}) → [data-html="name"] (e.g. the payments summary line)
        table.on('xhr', function (e, settings, json) {
            Object.keys((json && json.counts) || {}).forEach(function (name) {
                document.querySelectorAll('[data-counter="' + name + '"]').forEach(function (el) { el.textContent = json.counts[name]; });
            });
            Object.keys((json && json.html) || {}).forEach(function (name) {
                document.querySelectorAll('[data-html="' + name + '"]').forEach(function (el) { el.innerHTML = json.html[name]; });
            });
        });

        table.on('error', function (e, settings, techNote, message) {
            console.error('DataTables:', message);
            var columnsCount = tableEl.querySelectorAll('thead th').length;
            tableEl.querySelector('tbody').innerHTML = '<tr><td colspan="' + columnsCount + '" class="text-center text-danger py-4">' + t('table.failed') + '</td></tr>';
        });

        if (!form) {
            return;
        }

        // the value a tab filter goes back to: its [data-default-tab], else ''
        function defaultTab(name) {
            var tab = form.querySelector('[data-filter-tab][data-default-tab][data-name="' + name + '"]');
            return tab ? tab.dataset.value : '';
        }

        // the number of filters applied inside a collapsed panel, on its button
        function updatePanelCount() {
            form.querySelectorAll('[data-filters-panel]').forEach(function (button) {
                var badge = button.querySelector('[data-panel-count]');
                var fields = form.querySelectorAll(button.dataset.bsTarget + ' [name]');
                var count = Array.prototype.filter.call(fields, function (el) { return el.type === 'checkbox' ? el.checked : el.value !== ''; }).length;
                badge.textContent = count;
                badge.hidden = count === 0;
            });
        }

        function updateClearButton() {
            updatePanelCount();
            if (!clearButton) {
                return;
            }
            var count = (searchInput && searchInput.value.trim() ? 1 : 0);
            var values = filterValues();
            // the date field (layoutmodule::partials.date-range-filter) = ONE filter: date_from only (with the tab it set to All),
            // not counted while on its default day (a list without tabs)
            var dateBox = form.querySelector('[data-date-range]');
            var dateSet = !!values.date_from && !(dateBox && values.date_from === dateBox.dataset.dateDefault && values.date_to === values.date_from)
                && !(dateBox && dateBox.dataset.dateInitial === values.date_from + ',' + values.date_to);
            Object.keys(values).forEach(function (name) {
                if (form.querySelector('input[name="' + name + '"][data-filter-keep]')) {
                    return;
                }
                if (name === 'date_to' || (name === 'date_from' && !dateSet) || (name === 'tab' && dateSet)) {
                    return;
                }
                count += values[name] !== defaultTab(name) ? 1 : 0;
            });
            clearButton.disabled = count === 0;
            var badge = clearButton.querySelector('[data-count]');
            if (badge) {
                badge.textContent = count;
                badge.hidden = count === 0;
            }
        }

        // search while typing (small delay), Enter = now
        var timer;
        if (searchInput) {
            searchInput.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(function () { table.search(searchInput.value).draw(); }, 400);
            });
        }
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            clearTimeout(timer);
            table.search(searchInput ? searchInput.value : '').draw();
            updateClearButton();
        });

        // selects / other inputs
        form.addEventListener('change', function (e) {
            if (e.target !== searchInput) {
                columnsVisibility();
                table.draw();
            }
            updateClearButton();
        });
        form.addEventListener('input', updateClearButton);

        // status tabs: set the hidden input of the same name
        form.querySelectorAll('[data-filter-tab]').forEach(function (tab) {
            tab.addEventListener('click', function () {
                form.querySelector('input[type=hidden][name="' + tab.dataset.name + '"]').value = tab.dataset.value;
                form.querySelectorAll('[data-filter-tab][data-name="' + tab.dataset.name + '"]').forEach(function (other) {
                    other.classList.toggle('active', other === tab);
                });
                table.draw();
                updateClearButton();
            });
        });

        form.addEventListener('reset', function () {
            setTimeout(function () {
                // hidden inputs are not reset by the browser
                form.querySelectorAll('input[type=hidden]:not([data-filter-keep])').forEach(function (input) { input.value = defaultTab(input.name); });
                form.querySelectorAll('[data-filter-tab]').forEach(function (tab) {
                    if (form.querySelector('input[name="' + tab.dataset.name + '"][data-filter-keep]')) return;
                    tab.classList.toggle('active', tab.dataset.value === defaultTab(tab.dataset.name));
                });
                clearTimeout(timer);
                columnsVisibility();
                table.search('').draw();
                updateClearButton();
            });
        });

        updateClearButton();
    }

    document.querySelectorAll('table[data-datatable]').forEach(initDataTable);
})(jQuery);
