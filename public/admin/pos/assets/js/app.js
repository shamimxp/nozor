// Full screen toggle (guarded when button is absent)
document.addEventListener("DOMContentLoaded", function () {
    const fullScreenBtn = document.getElementById("fullsecreen_btn");
    if (fullScreenBtn) {
        fullScreenBtn.addEventListener("click", function () {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen();
            } else {
                document.exitFullscreen();
            }
        });
    }

    // Payment method conditional rows inside legacy modals
    const paymentMethodSelects = document.getElementsByClassName("paymentMethod");
    [...paymentMethodSelects].forEach((selectItem, index) => {
        const cardPaymentRow = document.getElementsByClassName("cardpayment_row")[index];
        const chequePaymentRow = document.getElementsByClassName("cheque_payment_row")[index];
        const bankPaymentRow = document.getElementsByClassName("bank_payment_row")[index];
        const customerPaymentRow = document.getElementsByClassName("cutomer_payment_row")[index];

        selectItem.addEventListener("change", function () {
            const selectedValue = selectItem.value || "";
            if (cardPaymentRow) cardPaymentRow.classList.toggle("show", selectedValue === "Card");
            if (chequePaymentRow) chequePaymentRow.classList.toggle("show", selectedValue === "Cheque");
            if (bankPaymentRow) bankPaymentRow.classList.toggle("show", selectedValue === "Bank Transfer");
            if (customerPaymentRow) customerPaymentRow.classList.toggle("show", selectedValue.startsWith("Customer Payment"));
        });
    });

    // Optional header calculator popover (guarded when absent)
    const calculator = document.getElementById("calculator");
    const calculatorBtn = document.getElementById("calculator_btn");
    if (calculator && calculatorBtn) {
        calculatorBtn.addEventListener("click", function () {
            calculator.classList.toggle("showCal");
        });

        window.addEventListener("click", function (e) {
            const eventTarget = e.target;
            if (eventTarget && !eventTarget.closest("#calculator") && !eventTarget.closest("#calculator_btn")) {
                calculator.classList.remove("showCal");
            }
        });
    }
});
