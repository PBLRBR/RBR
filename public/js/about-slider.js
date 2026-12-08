(() => {
  const slider = document.querySelector('[data-about-slider]');
  if (!slider) return;

  const slides = [...slider.querySelectorAll('.about-slide')];
  const dots = [...slider.querySelectorAll('.about-slider-dot')];
  const previous = slider.querySelector('.about-slider-prev');
  const next = slider.querySelector('.about-slider-next');
  if (slides.length < 2) return;

  let activeIndex = 0;
  let timer;
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

  function showSlide(index) {
    activeIndex = (index + slides.length) % slides.length;
    slides.forEach((slide, i) => {
      const isActive = i === activeIndex;
      slide.classList.toggle('is-active', isActive);
      slide.setAttribute('aria-hidden', String(!isActive));
    });
    dots.forEach((dot, i) => {
      const isActive = i === activeIndex;
      dot.classList.toggle('is-active', isActive);
      if (isActive) dot.setAttribute('aria-current', 'true');
      else dot.removeAttribute('aria-current');
    });
  }

  function stopTimer() {
    window.clearInterval(timer);
    timer = undefined;
  }

  function startTimer() {
    stopTimer();
    if (document.hidden || reducedMotion.matches || slider.matches(':hover') || slider.contains(document.activeElement)) return;
    timer = window.setInterval(() => showSlide(activeIndex + 1), 5000);
  }

  previous.addEventListener('click', () => { showSlide(activeIndex - 1); startTimer(); });
  next.addEventListener('click', () => { showSlide(activeIndex + 1); startTimer(); });
  dots.forEach((dot, i) => dot.addEventListener('click', () => { showSlide(i); startTimer(); }));

  slider.addEventListener('mouseenter', stopTimer);
  slider.addEventListener('mouseleave', startTimer);
  slider.addEventListener('focusin', stopTimer);
  slider.addEventListener('focusout', (event) => {
    if (!slider.contains(event.relatedTarget)) startTimer();
  });
  document.addEventListener('visibilitychange', startTimer);
  reducedMotion.addEventListener?.('change', startTimer);
  startTimer();
})();
