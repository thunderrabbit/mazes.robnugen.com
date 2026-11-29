// Sends each password field as the hex of its UTF-8 bytes under <name>_hex,
// so DreamHost's firewall never reads the password itself (see
// classes/Input/PasswordField.php, which decodes it).
//
// This works in the form's "formdata" event, on the copy of the entries being
// sent. The field on the page is left alone: overwriting its value, or removing
// its name, would make a password manager save the hex, or not offer to save.
(function () {
    'use strict';
    if (typeof TextEncoder === 'undefined' || typeof FormDataEvent === 'undefined') {
        return;
    }
    var encoder = new TextEncoder();
    document.addEventListener('formdata', function (event) {
        var form = event.target;
        var fields = form.querySelectorAll('input[data-send-as-hex][name]');
        Array.prototype.forEach.call(fields, function (field) {
            var name = field.name;
            if (!event.formData.has(name)) {
                return;
            }
            var hex = Array.prototype.map.call(
                encoder.encode(String(event.formData.get(name))),
                function (byte) { return byte.toString(16).padStart(2, '0'); }
            ).join('');
            event.formData.delete(name);
            event.formData.set(name + '_hex', hex);
        });
    }, true);
}());
