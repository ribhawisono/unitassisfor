const selector = 'img[data-image-fallback], .rich-content img, .article-figure img';
const fallback = image => {
    if (!(image instanceof HTMLImageElement) || !image.matches(selector) || image.dataset.fallbackApplied) return;
    image.dataset.fallbackApplied = 'true';
    image.dataset.originalSrc = image.getAttribute('src') || '';
    image.removeAttribute('srcset');
    image.src = '/images/content-placeholder.svg';
};
// Capture catches image errors even for asynchronously inserted catalog results and editor figures.
document.addEventListener('error', event => fallback(event.target), true);
const check = () => document.querySelectorAll(selector).forEach(image => {
    if (image.complete && image.naturalWidth === 0) fallback(image);
});
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', check, { once: true });
else check();
