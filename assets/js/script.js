// Simple client-side form validation (optional)
document.addEventListener("DOMContentLoaded", function () {
    const forms = document.querySelectorAll("form");

    forms.forEach(form => {
        form.addEventListener("submit", function (e) {
            const requiredInputs = form.querySelectorAll("[required]");
            let valid = true;

            requiredInputs.forEach(input => {
                if (!input.value.trim()) {
                    input.style.border = "1px solid red";
                    valid = false;
                } else {
                    input.style.border = "1px solid #ced4da";
                }
            });

            if (!valid) {
                e.preventDefault();
                alert("Please fill all required fields!");
            }
        });
    });
});

// Optional: star rating live value display
const ratingInputs = document.querySelectorAll(".star-rating input");
ratingInputs.forEach(input => {
    input.addEventListener("change", () => {
        console.log("User rated:", input.value);
    });
});