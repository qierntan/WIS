//Slideshow js
document.addEventListener('DOMContentLoaded', function () {
    if (sessionStorage.getItem('notEnoughStockAlertShown') !== null) {
        sessionStorage.removeItem('notEnoughStockAlertShown');
    }
});

var slideIndex = 0;
showSlides();

function showSlides() {
    var slides = document.getElementsByClassName("mySlides");
    for (var i = 0; i < slides.length; i++) {
        slides[i].style.display = "none";
    }
    slideIndex++;
    if (slideIndex > slides.length) {
        slideIndex = 1;
    }
    slides[slideIndex - 1].style.display = "block";
    setTimeout(showSlides, 5000);
}

function plusSlides(n) {
    showSlides(slideIndex += n);
}

//Transitions js
const contentContainers = document.querySelectorAll('.experience-content, .seeds-content');

//detect when the sections enter viewport
const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.classList.add('in-view'); 
        } else {
            entry.target.classList.remove('in-view');
        }
    });
}, { threshold: 0.4 }); 

contentContainers.forEach(container => {
    observer.observe(container);
});


// Copy jquery
function copyFunction(button) {
    const code = $(button).siblings(".promo-code").find(".code").val();

    navigator.clipboard.writeText(code)
        .then(() => {
            alert("Promotion code copied: " + code);
        })
        .catch(err => {
            console.error("Failed to copy: ", err);
            alert("Failed to copy the promotion code. Please try again.");
        });
}


// Function to calculate expiration time
// function calculateExpiration(expiryDate) {
//     const now = new Date();
//     const endDate = new Date(expiryDate);
//     const diffTime = endDate - now;
//     const days = Math.floor(diffTime / (1000 * 60 * 60 * 24));
//     const hours = Math.floor((diffTime % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
//     return `${days} days and ${hours} hours`;
// }