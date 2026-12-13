function updateLoanMode(form) {
    const loanType = form.querySelector('[data-loan-type]').value;
    const isPhysical = loanType === 'physical';
    const physicalPanel = form.querySelector('[data-loan-physical]');
    const digitalPanel = form.querySelector('[data-loan-digital]');
    const physicalBook = form.querySelector('[data-loan-physical-book]');
    const physicalCode = form.querySelector('[data-loan-physical-code]');
    const digitalBook = form.querySelector('[data-loan-digital-book]');

    physicalPanel.hidden = !isPhysical;
    digitalPanel.hidden = isPhysical;
    physicalBook.disabled = !isPhysical;
    physicalCode.disabled = !isPhysical;
    digitalBook.disabled = isPhysical;
    physicalBook.required = isPhysical && !physicalCode.value.trim();
    physicalCode.required = isPhysical && !physicalBook.value;
    digitalBook.required = !isPhysical;
}

export function initializeLoanForms(root = document) {
    root.querySelectorAll('[data-loan-form]').forEach((form) => {
        const loanType = form.querySelector('[data-loan-type]');
        const physicalBook = form.querySelector('[data-loan-physical-book]');
        const physicalCode = form.querySelector('[data-loan-physical-code]');

        loanType.addEventListener('change', () => updateLoanMode(form));
        physicalBook.addEventListener('change', () => updateLoanMode(form));
        physicalCode.addEventListener('input', () => updateLoanMode(form));

        updateLoanMode(form);
    });
}

initializeLoanForms();
