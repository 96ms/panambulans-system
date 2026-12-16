(() => {
    const assetsBase = document.body.dataset.assetsUrl || '/assets';

    function normalizePath(pathname) {
        if (!pathname) {
            return '/';
        }
        const trimmed = pathname.replace(/\/+$/, '');
        return trimmed === '' ? '/' : trimmed;
    }

    function initActiveNav() {
        const currentPath = normalizePath(window.location.pathname);
        const links = Array.from(document.querySelectorAll('.nav-link'));
        let bestLink = null;
        let bestLength = -1;

        for (const link of links) {
            let linkPath;
            try {
                linkPath = normalizePath(new URL(link.href, window.location.origin).pathname);
            } catch {
                continue;
            }
            const isExact = currentPath === linkPath;
            const isPrefix = currentPath.startsWith(linkPath === '/' ? '/' : linkPath + '/');
            if ((isExact || isPrefix) && linkPath.length > bestLength) {
                bestLength = linkPath.length;
                bestLink = link;
            }
        }

        if (bestLink) {
            bestLink.classList.add('is-active');
            bestLink.setAttribute('aria-current', 'page');
        }
    }

    function initNavDrawer() {
        const toggleBtn = document.querySelector('[data-nav-toggle]');
        const drawer = document.querySelector('[data-nav-drawer]');
        const backdrop = document.querySelector('[data-nav-backdrop]');
        const closeBtn = document.querySelector('[data-nav-close]');
        if (!toggleBtn || !drawer || !backdrop) {
            return;
        }

        const desktopQuery = window.matchMedia('(min-width: 960px)');
        let isOpen = false;

        function openDrawer() {
            if (desktopQuery.matches || isOpen) {
                return;
            }
            isOpen = true;
            backdrop.hidden = false;
            drawer.classList.add('is-open');
            document.body.classList.add('nav-locked');
            toggleBtn.setAttribute('aria-expanded', 'true');
            window.requestAnimationFrame(() => {
                backdrop.classList.add('is-open');
            });
            if (closeBtn) {
                closeBtn.focus();
            }
        }

        function closeDrawer(restoreFocus) {
            if (!isOpen) {
                return;
            }
            isOpen = false;
            drawer.classList.remove('is-open');
            backdrop.classList.remove('is-open');
            document.body.classList.remove('nav-locked');
            toggleBtn.setAttribute('aria-expanded', 'false');
            window.setTimeout(() => {
                if (!isOpen) {
                    backdrop.hidden = true;
                }
            }, 190);
            if (restoreFocus) {
                toggleBtn.focus();
            }
        }

        toggleBtn.addEventListener('click', () => {
            if (isOpen) {
                closeDrawer(true);
            } else {
                openDrawer();
            }
        });

        if (closeBtn) {
            closeBtn.addEventListener('click', () => closeDrawer(true));
        }

        backdrop.addEventListener('click', () => closeDrawer(true));

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && isOpen) {
                closeDrawer(true);
            }
        });

        desktopQuery.addEventListener('change', (event) => {
            if (event.matches) {
                isOpen = false;
                drawer.classList.remove('is-open');
                backdrop.classList.remove('is-open');
                backdrop.hidden = true;
                document.body.classList.remove('nav-locked');
                toggleBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    function initUserMenu() {
        const container = document.querySelector('[data-user-menu]');
        const trigger = document.querySelector('[data-user-menu-trigger]');
        const panel = document.querySelector('[data-user-menu-panel]');
        if (!container || !trigger || !panel) {
            return;
        }

        function setOpen(open) {
            panel.hidden = !open;
            trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        trigger.addEventListener('click', () => {
            const currentlyOpen = !panel.hidden;
            closeAllVehicleListboxes();
            setOpen(!currentlyOpen);
        });

        document.addEventListener('click', (event) => {
            if (!panel.hidden && event.target instanceof Node && !container.contains(event.target)) {
                setOpen(false);
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !panel.hidden) {
                setOpen(false);
                trigger.focus();
            }
        });
    }

    function initPasswordToggles() {
        document.addEventListener('click', (event) => {
            const target = event.target;
            if (!(target instanceof Element)) {
                return;
            }
            const button = target.closest('[data-password-toggle]');
            if (!(button instanceof HTMLButtonElement)) {
                return;
            }
            const wrap = button.closest('.input-password-wrap');
            if (!wrap) {
                return;
            }
            const input = wrap.querySelector('input');
            if (!(input instanceof HTMLInputElement)) {
                return;
            }
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.setAttribute('aria-pressed', show ? 'true' : 'false');
            button.setAttribute('aria-label', show ? 'Ukryj hasło' : 'Pokaż hasło');
        });
    }

    function createEuPlateNode(registrationText) {
        const plate = document.createElement('span');
        plate.className = 'eu-plate';

        const strip = document.createElement('span');
        strip.className = 'eu-plate-strip';
        strip.textContent = 'PL';

        const code = document.createElement('span');
        code.className = 'eu-plate-code';
        code.textContent = registrationText;

        plate.appendChild(strip);
        plate.appendChild(code);
        return plate;
    }

    function renderOptionContent(container, labelText, registrationText, isPlaceholder) {
        container.replaceChildren();
        const nameEl = document.createElement('span');
        nameEl.className = isPlaceholder ? 'vehicle-option-placeholder' : 'vehicle-option-name';
        nameEl.textContent = labelText;
        container.appendChild(nameEl);

        if (registrationText !== '') {
            container.appendChild(createEuPlateNode(registrationText));
        }
    }

    const activeVehicleWidgets = [];

    function closeAllVehicleListboxes(exceptWidget) {
        for (const widget of activeVehicleWidgets) {
            if (widget !== exceptWidget) {
                widget.close(false);
            }
        }
    }

    function initVehicleSelects() {
        const selects = document.querySelectorAll('select[data-vehicle-select]');
        let instanceCounter = 0;

        for (const select of selects) {
            if (!(select instanceof HTMLSelectElement)) {
                continue;
            }
            instanceCounter += 1;
            const listboxId = 'vehicle-listbox-' + instanceCounter;

            const wrapper = document.createElement('div');
            wrapper.className = 'vehicle-select';
            select.parentNode.insertBefore(wrapper, select);
            wrapper.appendChild(select);
            select.classList.add('vehicle-select-native');
            select.tabIndex = -1;
            select.setAttribute('aria-hidden', 'true');

            const trigger = document.createElement('button');
            trigger.type = 'button';
            trigger.className = 'vehicle-select-trigger';
            trigger.setAttribute('aria-haspopup', 'listbox');
            trigger.setAttribute('aria-expanded', 'false');
            trigger.setAttribute('aria-controls', listboxId);
            if (select.id) {
                const label = document.querySelector('label[for="' + CSS.escape(select.id) + '"]');
                if (label) {
                    if (!label.id) {
                        label.id = select.id + '-label';
                    }
                    trigger.setAttribute('aria-labelledby', label.id);
                    label.addEventListener('click', (event) => {
                        event.preventDefault();
                        trigger.focus();
                    });
                }
            }

            const valueBox = document.createElement('span');
            valueBox.className = 'vehicle-select-value';

            const chevron = document.createElement('img');
            chevron.className = 'vehicle-select-chevron';
            chevron.src = assetsBase + '/icons/chevron-down.svg';
            chevron.alt = '';
            chevron.width = 16;
            chevron.height = 16;

            trigger.appendChild(valueBox);
            trigger.appendChild(chevron);

            const listbox = document.createElement('ul');
            listbox.id = listboxId;
            listbox.className = 'vehicle-select-listbox';
            listbox.setAttribute('role', 'listbox');
            listbox.tabIndex = -1;
            listbox.hidden = true;

            const optionNodes = [];
            const options = Array.from(select.options);

            options.forEach((opt, idx) => {
                const li = document.createElement('li');
                li.id = listboxId + '-opt-' + idx;
                li.className = 'vehicle-select-option';
                li.setAttribute('role', 'option');
                li.dataset.value = opt.value;
                li.dataset.index = String(idx);
                li.setAttribute('aria-selected', opt.selected ? 'true' : 'false');

                const reg = (opt.dataset.reg || '').trim();
                const text = (opt.textContent || '').trim();
                const isPlaceholder = opt.value === '' || opt.value === '0';

                renderOptionContent(li, text, reg, isPlaceholder);
                listbox.appendChild(li);
                optionNodes.push(li);
            });

            wrapper.appendChild(trigger);
            wrapper.appendChild(listbox);

            let open = false;
            let focusedIndex = Math.max(0, select.selectedIndex);
            let searchBuffer = '';
            let searchTimer = 0;

            function syncFromSelect() {
                const idx = Math.max(0, select.selectedIndex);
                const selectedOpt = select.options[idx];
                if (selectedOpt) {
                    const reg = (selectedOpt.dataset.reg || '').trim();
                    const text = (selectedOpt.textContent || '').trim();
                    const isPlaceholder = selectedOpt.value === '' || selectedOpt.value === '0';
                    renderOptionContent(valueBox, text, reg, isPlaceholder);
                }
                optionNodes.forEach((node, i) => {
                    node.setAttribute('aria-selected', i === idx ? 'true' : 'false');
                });
                focusedIndex = idx;
            }

            function setFocusedOption(idx) {
                if (optionNodes.length === 0) {
                    return;
                }
                const clamped = Math.max(0, Math.min(optionNodes.length - 1, idx));
                optionNodes.forEach((node, i) => {
                    node.classList.toggle('is-focused', i === clamped);
                });
                focusedIndex = clamped;
                const activeNode = optionNodes[clamped];
                listbox.setAttribute('aria-activedescendant', activeNode.id);
                activeNode.scrollIntoView({ block: 'nearest' });
            }

            function openList() {
                if (open) {
                    return;
                }
                closeAllVehicleListboxes(widgetApi);
                const userPanel = document.querySelector('[data-user-menu-panel]');
                const userTrigger = document.querySelector('[data-user-menu-trigger]');
                if (userPanel && userTrigger && !userPanel.hidden) {
                    userPanel.hidden = true;
                    userTrigger.setAttribute('aria-expanded', 'false');
                }

                open = true;
                listbox.hidden = false;
                trigger.setAttribute('aria-expanded', 'true');
                setFocusedOption(Math.max(0, select.selectedIndex));
                listbox.focus();
            }

            function closeList(restoreFocus) {
                if (!open) {
                    return;
                }
                open = false;
                listbox.hidden = true;
                trigger.setAttribute('aria-expanded', 'false');
                listbox.removeAttribute('aria-activedescendant');
                if (restoreFocus) {
                    trigger.focus();
                }
            }

            function commitIndex(idx) {
                if (idx < 0 || idx >= select.options.length) {
                    return;
                }
                select.selectedIndex = idx;
                select.dispatchEvent(new Event('change', { bubbles: true }));
                syncFromSelect();
                closeList(true);
            }

            const widgetApi = { close: closeList };
            activeVehicleWidgets.push(widgetApi);

            trigger.addEventListener('click', () => {
                if (open) {
                    closeList(true);
                } else {
                    openList();
                }
            });

            trigger.addEventListener('keydown', (event) => {
                if (event.key === 'ArrowDown' || event.key === 'ArrowUp' || event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    openList();
                }
            });

            listbox.addEventListener('click', (event) => {
                const target = event.target;
                if (!(target instanceof Element)) {
                    return;
                }
                const item = target.closest('.vehicle-select-option');
                if (!(item instanceof HTMLLIElement)) {
                    return;
                }
                const idx = Number(item.dataset.index);
                if (!Number.isNaN(idx)) {
                    commitIndex(idx);
                }
            });

            listbox.addEventListener('keydown', (event) => {
                if (event.key === 'ArrowDown') {
                    event.preventDefault();
                    setFocusedOption(focusedIndex + 1);
                } else if (event.key === 'ArrowUp') {
                    event.preventDefault();
                    setFocusedOption(focusedIndex - 1);
                } else if (event.key === 'Home') {
                    event.preventDefault();
                    setFocusedOption(0);
                } else if (event.key === 'End') {
                    event.preventDefault();
                    setFocusedOption(optionNodes.length - 1);
                } else if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    commitIndex(focusedIndex);
                } else if (event.key === 'Escape') {
                    event.preventDefault();
                    closeList(true);
                } else if (event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
                    window.clearTimeout(searchTimer);
                    searchBuffer += event.key.toLowerCase();
                    searchTimer = window.setTimeout(() => {
                        searchBuffer = '';
                    }, 600);
                    const matchIdx = options.findIndex((opt) => {
                        const code = (opt.textContent || '').toLowerCase();
                        const reg = (opt.dataset.reg || '').toLowerCase();
                        return code.includes(searchBuffer) || reg.includes(searchBuffer);
                    });
                    if (matchIdx >= 0) {
                        setFocusedOption(matchIdx);
                    }
                }
            });

            document.addEventListener('click', (event) => {
                if (open && event.target instanceof Node && !wrapper.contains(event.target)) {
                    closeList(false);
                }
            });

            select.addEventListener('change', syncFromSelect);
            select.addEventListener('invalid', () => {
                trigger.focus();
            });

            if (select.form) {
                select.form.addEventListener('reset', () => {
                    window.setTimeout(syncFromSelect, 0);
                });
            }

            syncFromSelect();
        }
    }

    function initEmptyTables() {
        const tables = document.querySelectorAll('.data-table');
        for (const table of tables) {
            const tbody = table.tBodies[0];
            if (!tbody || tbody.rows.length > 0) {
                continue;
            }
            const colCount = table.tHead && table.tHead.rows[0] ? table.tHead.rows[0].cells.length : 1;
            const row = document.createElement('tr');
            row.className = 'table-empty-row';
            const cell = document.createElement('td');
            cell.colSpan = Math.max(1, colCount);
            cell.textContent = 'Brak danych do wyświetlenia.';
            row.appendChild(cell);
            tbody.appendChild(row);
        }
    }

    initActiveNav();
    initNavDrawer();
    initUserMenu();
    initPasswordToggles();
    initVehicleSelects();
    initEmptyTables();
})();