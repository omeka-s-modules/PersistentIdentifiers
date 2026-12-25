$(document).ready(function () {
    const noneRadio = $('input[type="radio"][value="none"]');
    const ezidRadio = $('input[type="radio"][value="ezid"]');
    const dataciteRadio = $('input[type="radio"][value="datacite"]');
    const localArkRadio = $('input[type="radio"][value="localark"]');

    const sections = [
        '#ezid-configuration',
        '#datacite-configuration',
        '#datacite-required-metadata',
        '#datacite-optional-metadata',
        '#local-ark-configuration',
    ];

    // Record each input's initial required state once before hiding inactive sections
    sections.forEach(selector => {
        $(selector).find(':input[required]').attr('data-originally-required', '1');
    });

    const show = selector => $(selector).removeClass('inactive');
    const hide = selector => $(selector).addClass('inactive');
    const disableSection = selector => $(selector).find(':input').prop('disabled', true).removeAttr('required');
    const enableSection = selector => {
        $(selector).find(':input').prop('disabled', false);
        $(selector).find(':input[data-originally-required="1"]').attr('required', 'required');
    };

    const hideAll = () => {
        sections.forEach(selector => {
            hide(selector);
            disableSection(selector);
        });
    };

    const activateEzid = () => {
        hideAll();
        show('#ezid-configuration');
        enableSection('#ezid-configuration');
    };

    const activateDatacite = () => {
        hideAll();
        show('#datacite-configuration');
        show('#datacite-required-metadata');
        show('#datacite-optional-metadata');
        enableSection('#datacite-configuration');
        enableSection('#datacite-required-metadata');
        enableSection('#datacite-optional-metadata');
    };

    const activateLocalArk = () => {
        hideAll();
        show('#local-ark-configuration');
        enableSection('#local-ark-configuration');
    };

    hideAll();

    if (ezidRadio.prop('checked')) activateEzid();
    else if (dataciteRadio.prop('checked')) activateDatacite();
    else if (localArkRadio.prop('checked')) activateLocalArk();

    noneRadio.on('change', function () { if (this.checked) hideAll(); });
    ezidRadio.on('change', function () { if (this.checked) activateEzid(); });
    dataciteRadio.on('change', function () { if (this.checked) activateDatacite(); });
    localArkRadio.on('change', function () { if (this.checked) activateLocalArk(); });
});
