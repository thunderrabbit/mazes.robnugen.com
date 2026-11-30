// The admin's new-maze form (templates/admin/maze_new.tpl.php).
//
// It fills in the slug from the title and the image name from the slug until
// Rob types in them, opens badmin's upload popup, and adds one row to the
// form for each image badmin says it filed.
//
// badmin answers with window.opener.postMessage(). Any window can post a
// message here, so nothing in one is used until its origin, its sender and
// every value in it have been checked, and the rows are built with DOM calls
// only: no string from a message is ever parsed as HTML. The server checks
// the same values again on Save (classes/Maze/NewMazeForm.php).
(function () {
    'use strict';

    var BADMIN_ORIGIN = 'https://badmin.robnugen.com';
    var UPLOAD_URL = BADMIN_ORIGIN + '/upload/';
    var IMAGE_PREFIX = 'https://b.robnugen.com/art/mazes/';
    // The same pattern as Maze\MazeImage::URL_PATTERN.
    var IMAGE_URL = /^https:\/\/b\.robnugen\.com\/art\/mazes\/[0-9]{4}\/[A-Za-z0-9_-]+\.[A-Za-z0-9]+$/;
    // What badmin accepts as ?date=: a real day from here to tomorrow in Tokyo.
    var FIRST_DATE = '2000-01-01';
    var SIDE_MAX = 20000;
    var SLUG_MAX = 190;
    // A slug becomes a folder name, which holds 255 bytes.
    var SLUG_MAX_BYTES = 255;

    var form = document.getElementById('maze-form');
    if (!form) {
        return;
    }
    var title = document.getElementById('maze-title');
    var slug = document.getElementById('maze-slug');
    var date = document.getElementById('maze-date');
    var imageName = document.getElementById('maze-image-name');
    var upload = document.getElementById('maze-upload');
    var note = document.getElementById('maze-upload-note');
    var images = document.getElementById('maze-images');
    var popup = null;

    function pad(number) {
        return (number < 10 ? '0' : '') + number;
    }

    // A form nobody has typed in arrives with today in UTC. Make it today here.
    if (date.hasAttribute('data-fresh')) {
        var now = new Date();
        date.value = now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate());
    }

    // ---- Slug from the title, image name from the slug ----

    function slugOf(text) {
        var made = text.toLowerCase().replace(/[^\p{Ll}\p{Lo}\p{N}]+/gu, '-');
        var characters = Array.from(made.replace(/^-+/, '')).slice(0, SLUG_MAX);
        var encoder = new TextEncoder();
        while (encoder.encode(characters.join('')).length > SLUG_MAX_BYTES) {
            characters.pop();
        }
        return characters.join('').replace(/-+$/, '');
    }

    function imageNameOf(slugText) {
        return /^[a-z0-9-]+$/.test(slugText) ? slugText.replace(/-/g, '_') : '';
    }

    // A box that already holds something (the form shown again after a
    // problem) counts as typed in.
    var slugTyped = slug.value !== '';
    var imageNameTyped = imageName.value !== '';

    function followSlug() {
        if (!imageNameTyped) {
            imageName.value = imageNameOf(slug.value);
        }
    }

    title.addEventListener('input', function () {
        if (!slugTyped) {
            slug.value = slugOf(title.value);
            followSlug();
        }
    });
    slug.addEventListener('input', function () {
        slugTyped = true;
        followSlug();
    });
    imageName.addEventListener('input', function () {
        imageNameTyped = true;
    });

    // ---- The upload popup ----

    function say(text) {
        note.textContent = text;
    }

    function isRealDate(text) {
        var parts = /^([0-9]{4})-([0-9]{2})-([0-9]{2})$/.exec(text);
        if (!parts) {
            return false;
        }
        var day = new Date(Date.UTC(Number(parts[1]), Number(parts[2]) - 1, Number(parts[3])));
        return day.toISOString().slice(0, 10) === text;
    }

    function tomorrowInTokyo() {
        var today = new Intl.DateTimeFormat('en-CA', {
            timeZone: 'Asia/Tokyo',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit'
        }).format(new Date());
        var parts = today.split('-');
        var next = new Date(Date.UTC(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]) + 1));
        return next.toISOString().slice(0, 10);
    }

    upload.addEventListener('click', function () {
        var name = imageName.value.trim();
        if (name === '') {
            say('Type an image name first.');
            imageName.focus();
            return;
        }
        if (!/^[a-z0-9_-]+$/.test(name)) {
            say('The image name can hold only a-z, 0-9, _ and -.');
            imageName.focus();
            return;
        }
        // badmin drops a date it will not take and files the image under
        // today's year, so the popup is not opened with one.
        if (!isRealDate(date.value) || date.value < FIRST_DATE || date.value > tomorrowInTokyo()) {
            say('badmin files images dated from 2000 to tomorrow. Change the date, or add the image later.');
            return;
        }
        var url = UPLOAD_URL + '?return=mazes&name=' + encodeURIComponent(name)
            + '&date=' + encodeURIComponent(date.value);
        // No "noopener": badmin answers through window.opener.
        popup = window.open(url, 'maze-upload', 'popup,width=900,height=800');
        say(popup ? 'Waiting for badmin.' : 'The browser blocked the popup. Allow popups for this site and try again.');
    });

    // ---- The message from badmin ----

    function isSide(value) {
        return Number.isSafeInteger(value) && value >= 1 && value <= SIDE_MAX;
    }

    function isImage(entry) {
        return entry !== null && typeof entry === 'object'
            && typeof entry.full === 'string' && IMAGE_URL.test(entry.full)
            && typeof entry.w1000 === 'string' && IMAGE_URL.test(entry.w1000)
            && typeof entry.thumb === 'string' && entry.thumb.indexOf(IMAGE_PREFIX) === 0
            && isSide(entry.width) && isSide(entry.height);
    }

    function hidden(name, value) {
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = String(value);
        return input;
    }

    // The same parts, in the same order, as a row the template prints.
    function addRow(image) {
        var row = document.createElement('li');
        row.className = 'maze-image';

        var preview = document.createElement('img');
        preview.setAttribute('src', image.thumb);
        preview.setAttribute('width', '120');
        preview.setAttribute('alt', '');
        row.appendChild(preview);

        row.appendChild(hidden('image_full[]', image.full));
        row.appendChild(hidden('image_w1000[]', image.w1000));
        row.appendChild(hidden('image_width[]', image.width));
        row.appendChild(hidden('image_height[]', image.height));

        var label = document.createElement('label');
        label.appendChild(document.createTextNode('Caption '));
        var caption = document.createElement('input');
        caption.type = 'text';
        caption.name = 'image_caption[]';
        label.appendChild(caption);
        row.appendChild(label);

        var remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'maze-image-remove';
        remove.textContent = 'Remove';
        row.appendChild(remove);

        images.appendChild(row);
        return caption;
    }

    window.addEventListener('message', function (event) {
        // Rob may have other badmin tabs open: only the popup this page opened counts.
        if (event.origin !== BADMIN_ORIGIN || popup === null || event.source !== popup) {
            return;
        }
        var data = event.data;
        if (data === null || typeof data !== 'object' || data.type !== 'maze-images' || data.v !== 1
            || !Array.isArray(data.images)) {
            return;
        }

        var added = 0;
        var refused = 0;
        var firstCaption = null;
        data.images.forEach(function (entry) {
            if (!isImage(entry)) {
                refused += 1;
                return;
            }
            var caption = addRow(entry);
            firstCaption = firstCaption || caption;
            added += 1;
        });

        var words = [];
        if (added > 0) {
            words.push(added === 1 ? 'Added 1 image. Give it a caption.' : 'Added ' + added + ' images. Give each a caption.');
        }
        if (refused > 0) {
            words.push(refused === 1
                ? 'An image came back with an address this form does not accept, and was left out.'
                : refused + ' images came back with addresses this form does not accept, and were left out.');
        }
        say(words.join(' '));
        if (firstCaption) {
            firstCaption.focus();
        }
    });

    // One listener for every Remove button, the rows the server printed included.
    images.addEventListener('click', function (event) {
        var button = event.target instanceof Element ? event.target.closest('.maze-image-remove') : null;
        var row = button ? button.closest('.maze-image') : null;
        if (row) {
            row.remove();
        }
    });
}());
