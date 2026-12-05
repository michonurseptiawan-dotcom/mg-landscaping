/* ==================================================
   TRANSACTION TOTAL CALCULATION
================================================== */

const quantityInput =
    document.getElementById("quantity");

const unitPriceInput =
    document.getElementById("unit_price");

const totalAmountInput =
    document.getElementById("total_amount");


function calculateTotalAmount() {

    const quantity =
        parseFloat(quantityInput.value);

    const unitPrice =
        parseFloat(unitPriceInput.value);


    if (
        !isNaN(quantity) &&
        !isNaN(unitPrice)
    ) {

        totalAmountInput.value =
            quantity * unitPrice;

    }

}


quantityInput.addEventListener(
    "input",
    calculateTotalAmount
);


unitPriceInput.addEventListener(
    "input",
    calculateTotalAmount
);

/* ==================================================
   CATEGORY OPTIONS
================================================== */

const transactionType =
    document.getElementById("transaction_type");

const category =
    document.getElementById("category");


const categoryOptions = {

    "Income": [
        "Customer Advance",
        "Final Payment"
    ],

    "Expense": [
        "Labor Expense",
        "Plant Expense",
        "Material Expense",
        "Transportation Expense",
        "Delivery Expense",
        "Food & Beverage Expense",
        "Supplies Expense",
        "Plant Maintenance Expense",
        "Other Project Expense"
    ],

    "Additional Fund": [
        "Additional Fund",
        "Fund Repayment"
    ]

};


/* ==================================================
   UPDATE CATEGORY OPTIONS
================================================== */

transactionType.addEventListener(
    "change",
    function () {

        category.innerHTML = "";

        const defaultOption =
            document.createElement("option");

        defaultOption.value = "";

        defaultOption.textContent =
            "Select category";

        category.appendChild(
            defaultOption
        );


        const selectedType =
            transactionType.value;

        if (
            categoryOptions[selectedType]
        ) {

            categoryOptions[selectedType]
                .forEach(function (item) {

                    const option =
                        document.createElement("option");

                    option.value = item;

                    option.textContent = item;

                    category.appendChild(
                        option
                    );

                });

        }

    }
);