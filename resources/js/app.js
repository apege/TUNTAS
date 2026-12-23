function initCustomSelects() {
    document.querySelectorAll('select:not([data-native-select])').forEach((select) => {
        if (select.dataset.customized === 'true') {
            return;
        }
        select.dataset.customized = 'true';

        const wrapper = document.createElement('div');
        wrapper.className = 'custom-select-wrapper relative inline-block';
        if (select.classList.contains('w-full')) {
            wrapper.classList.add('w-full');
        }

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = `${select.className} custom-select-trigger flex items-center justify-between gap-2 text-left cursor-pointer`;
        if (select.disabled) {
            trigger.disabled = true;
            trigger.classList.add('opacity-60', 'cursor-not-allowed');
        }

        const labelSpan = document.createElement('span');
        labelSpan.className = 'truncate';

        const chevron = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        chevron.setAttribute('class', 'w-4 h-4 text-[#1B4332] shrink-0 transition-transform duration-200');
        chevron.setAttribute('fill', 'none');
        chevron.setAttribute('viewBox', '0 0 24 24');
        chevron.setAttribute('stroke', 'currentColor');
        chevron.setAttribute('stroke-width', '2.5');
        chevron.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />';

        trigger.appendChild(labelSpan);
        trigger.appendChild(chevron);

        const menu = document.createElement('div');
        menu.className = 'custom-select-menu hidden absolute left-0 mt-2 min-w-full w-max max-w-[280px] max-h-60 overflow-y-auto rounded-2xl bg-[#FAF6F0] border border-white/95 shadow-[0_14px_30px_-8px_rgba(20,45,33,0.18),0_4px_12px_rgba(0,0,0,0.06)] p-1.5 z-[1200]';

        const syncDisplay = () => {
            const selectedOption = select.options[select.selectedIndex];
            labelSpan.textContent = selectedOption ? selectedOption.textContent : '';

            menu.querySelectorAll('.custom-select-option').forEach((btn) => {
                const isSelected = btn.dataset.value === select.value;
                btn.classList.toggle('bg-[#E8F1EC]', isSelected);
                btn.classList.toggle('text-[#1B4332]', isSelected);
                btn.classList.toggle('font-extrabold', isSelected);
                btn.classList.toggle('text-[#2E4237]', !isSelected);
                btn.classList.toggle('font-semibold', !isSelected);
                const check = btn.querySelector('.custom-select-check');
                if (check) {
                    check.classList.toggle('opacity-100', isSelected);
                    check.classList.toggle('opacity-0', !isSelected);
                }
            });
        };

        Array.from(select.options).forEach((opt) => {
            const optionBtn = document.createElement('button');
            optionBtn.type = 'button';
            optionBtn.dataset.value = opt.value;
            optionBtn.disabled = opt.disabled;
            optionBtn.className = 'custom-select-option w-full flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs text-left transition-colors hover:bg-[#EFEAE0] cursor-pointer';

            const textSpan = document.createElement('span');
            textSpan.className = 'truncate';
            textSpan.textContent = opt.textContent;

            const checkSvg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            checkSvg.setAttribute('class', 'custom-select-check w-3.5 h-3.5 text-[#1B4332] shrink-0 opacity-0 transition-opacity');
            checkSvg.setAttribute('fill', 'none');
            checkSvg.setAttribute('viewBox', '0 0 24 24');
            checkSvg.setAttribute('stroke', 'currentColor');
            checkSvg.setAttribute('stroke-width', '2.8');
            checkSvg.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />';

            optionBtn.appendChild(textSpan);
            optionBtn.appendChild(checkSvg);

            optionBtn.addEventListener('click', () => {
                if (select.value !== opt.value) {
                    select.value = opt.value;
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                }
                syncDisplay();
                menu.classList.add('hidden');
                chevron.classList.remove('rotate-180');
            });

            menu.appendChild(optionBtn);
        });

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            const isHidden = menu.classList.contains('hidden');
            document.querySelectorAll('.custom-select-menu').forEach((m) => m.classList.add('hidden'));
            document.querySelectorAll('.custom-select-trigger svg').forEach((c) => c.classList.remove('rotate-180'));
            if (isHidden) {
                menu.classList.remove('hidden');
                chevron.classList.add('rotate-180');
            }
        });

        select.addEventListener('change', syncDisplay);

        select.parentNode.insertBefore(wrapper, select);
        wrapper.appendChild(select);
        select.classList.add('sr-only');
        select.tabIndex = -1;
        wrapper.appendChild(trigger);
        wrapper.appendChild(menu);

        syncDisplay();
    });

    document.addEventListener('click', () => {
        document.querySelectorAll('.custom-select-menu').forEach((m) => m.classList.add('hidden'));
        document.querySelectorAll('.custom-select-trigger svg').forEach((c) => c.classList.remove('rotate-180'));
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.custom-select-menu').forEach((m) => m.classList.add('hidden'));
            document.querySelectorAll('.custom-select-trigger svg').forEach((c) => c.classList.remove('rotate-180'));
        }
    });
}

document.addEventListener('DOMContentLoaded', initCustomSelects);
