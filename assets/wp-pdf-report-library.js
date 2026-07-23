(function () {
    'use strict';

    function toggleYear(button) {
        var section = button.closest('.pdf-report-library__year');
        var panel = document.getElementById(button.getAttribute('aria-controls'));
        var open = button.getAttribute('aria-expanded') === 'true';

        button.setAttribute('aria-expanded', open ? 'false' : 'true');
        section.classList.toggle('is-open', !open);
        panel.hidden = open;
    }

    function togglePdf(button) {
        var viewer = document.getElementById(button.getAttribute('aria-controls'));
        var open = button.getAttribute('aria-expanded') === 'true';

        button.setAttribute('aria-expanded', open ? 'false' : 'true');
        button.textContent = open ? 'Переглянути' : 'Закрити';
        viewer.hidden = open;

        if (!open && !viewer.querySelector('object')) {
            var object = document.createElement('object');
            var fallback = document.createElement('p');
            var link = document.createElement('a');

            object.type = 'application/pdf';
            object.data = button.getAttribute('data-pdf');
            object.setAttribute('aria-label', 'Перегляд PDF');

            link.href = button.getAttribute('data-pdf');
            link.target = '_blank';
            link.rel = 'noopener';
            link.textContent = 'Відкрити PDF у новій вкладці';

            fallback.appendChild(document.createTextNode('Ваш браузер не показує PDF. '));
            fallback.appendChild(link);
            object.appendChild(fallback);
            viewer.appendChild(object);
        }
    }

    document.addEventListener('click', function (event) {
        var yearButton = event.target.closest('.pdf-report-library__year-button');
        var viewButton = event.target.closest('.pdf-report-library__view');

        if (yearButton) {
            toggleYear(yearButton);
        } else if (viewButton) {
            togglePdf(viewButton);
        }
    });
}());
