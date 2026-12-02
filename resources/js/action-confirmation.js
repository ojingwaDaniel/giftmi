function createDialog() {
    const dialog = document.createElement('dialog');
    dialog.className = 'action-confirmation fixed inset-0 m-auto w-[calc(100%-2rem)] max-w-lg overflow-visible border-0 bg-transparent p-0 text-left text-[#242824] shadow-none';
    dialog.setAttribute('aria-labelledby', 'action-confirmation-title');
    dialog.setAttribute('aria-describedby', 'action-confirmation-message');
    dialog.innerHTML = `
        <div class="overflow-hidden rounded-[1.75rem] border border-[#E7E0D2] bg-[#FAF7EF] shadow-[0_28px_90px_-28px_rgba(10,35,29,.58)]">
            <div class="h-1.5 bg-gradient-to-r from-[#183E35] via-[#D9B879] to-[#183E35]"></div>
            <div class="p-6 sm:p-8">
                <div class="flex items-start gap-4">
                    <span data-confirm-icon class="grid size-12 shrink-0 place-items-center rounded-2xl bg-[#F1E7D0] text-lg font-semibold text-[#8A7448]" aria-hidden="true">✓</span>
                    <div><p data-confirm-eyebrow class="text-[10px] font-bold uppercase tracking-[.2em] text-[#8A7448]">Please confirm</p><h2 id="action-confirmation-title" data-confirm-title class="mt-1 font-serif text-2xl text-[#183E35]">Confirm this action</h2></div>
                </div>
                <p id="action-confirmation-message" data-confirm-message class="mt-5 text-sm leading-6 text-[#62685F]"></p>
                <div class="mt-7 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button data-confirm-cancel type="button" class="rounded-full border border-[#DCD6C9] px-5 py-3 text-sm font-semibold text-[#53645D] transition hover:border-[#183E35] hover:bg-white">Go back</button>
                    <button data-confirm-submit type="button" class="rounded-full bg-[#183E35] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#28584D] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#D9B879]">Confirm</button>
                </div>
            </div>
        </div>`;

    return dialog;
}

export function setupActionConfirmation() {
    const dialog = createDialog();
    document.body.append(dialog);
    const title = dialog.querySelector('[data-confirm-title]');
    const message = dialog.querySelector('[data-confirm-message]');
    const submitButton = dialog.querySelector('[data-confirm-submit]');
    const cancelButton = dialog.querySelector('[data-confirm-cancel]');
    const icon = dialog.querySelector('[data-confirm-icon]');
    const eyebrow = dialog.querySelector('[data-confirm-eyebrow]');
    let pendingForm = null;
    let pendingSubmitter = null;

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm-action')) return;
        if (form.dataset.skipConfirmation === 'true') {
            delete form.dataset.skipConfirmation;
            return;
        }

        event.preventDefault();
        pendingForm = form;
        pendingSubmitter = event.submitter instanceof HTMLElement ? event.submitter : null;
        const confirmationData = (key, fallback) => pendingSubmitter?.dataset[key] || form.dataset[key] || fallback;
        title.textContent = confirmationData('confirmTitle', 'Confirm this action');
        message.textContent = confirmationData('confirmMessage', 'Review the details before continuing.');
        submitButton.textContent = confirmationData('confirmButton', 'Confirm');
        cancelButton.textContent = confirmationData('confirmCancel', 'Go back');
        eyebrow.textContent = confirmationData('confirmEyebrow', 'Please confirm');
        icon.textContent = confirmationData('confirmIcon', '✓');
        dialog.showModal();
    });

    cancelButton.addEventListener('click', () => {
        pendingForm = null;
        pendingSubmitter = null;
        dialog.close();
    });

    submitButton.addEventListener('click', () => {
        const form = pendingForm;
        const submitter = pendingSubmitter;
        pendingForm = null;
        pendingSubmitter = null;
        dialog.close();
        if (!form) return;
        form.dataset.skipConfirmation = 'true';
        if ((submitter instanceof HTMLButtonElement || submitter instanceof HTMLInputElement) && submitter.form === form) {
            form.requestSubmit(submitter);
        } else {
            form.requestSubmit();
        }
    });

    dialog.addEventListener('close', () => {
        pendingForm = null;
        pendingSubmitter = null;
    });
}
