//Slider js
let slideIndex = 0;

function moveSlide(direction) {
    const slides = document.querySelectorAll('.slide');
    slideIndex += direction;

    // loop slides
    if (slideIndex < 0) {
        slideIndex = slides.length - 1;
    } else if (slideIndex >= slides.length) {
        slideIndex = 0;
    }

    // move slider to current slide
    document.querySelector('.slider').style.transform = `translateX(-${slideIndex * 100}%)`;
}

// auto slide
setInterval(() => {
    moveSlide(1);
}, 5000); 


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



// Copy code to clipboard
function copyFunction() {
    const code = promoCodeText.textContent;
    navigator.clipboard.writeText(code).then(() => {
        alert('Promo code copied!');
    }).catch(err => {
        console.error('Error copying text: ', err);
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