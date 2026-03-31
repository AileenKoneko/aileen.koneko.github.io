document.querySelectorAll('.recommendation-expand').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var full = btn.nextElementSibling;
        var opening = full.hidden;
        full.hidden = !opening;
        btn.textContent = opening ? btn.dataset.collapse : btn.dataset.expand;
    });
});
