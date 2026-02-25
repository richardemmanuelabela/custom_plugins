new Swiper('.ecc-carousel', {
  slidesPerView: 5,
  spaceBetween: 20,
  loop: false, // ⭐ MUST be false
  pagination: { el: '.swiper-pagination', clickable: true },
  navigation: { nextEl: '.swiper-button-next', prevEl: '.swiper-button-prev' },
  breakpoints: {
    0: { slidesPerView: 1 },
    768: { slidesPerView: 3 },
    1200: { slidesPerView: 5 }
  }
});