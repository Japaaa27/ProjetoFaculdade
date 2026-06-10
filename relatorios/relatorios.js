document.querySelectorAll('.stat-bar-fill').forEach(el => {
  const w = el.style.width;
  el.style.width = '0%';
  requestAnimationFrame(() => {
    setTimeout(() => { el.style.transition = 'width 1s ease'; el.style.width = w; }, 100);
  });
});

document.querySelectorAll('.bar-fill').forEach(el => {
  const h = el.style.height;
  el.style.height = '0%';
  requestAnimationFrame(() => {
    setTimeout(() => { el.style.transition = 'height 1s ease'; el.style.height = h; }, 100);
  });
});
