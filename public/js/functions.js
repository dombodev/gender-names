// Current state of the names table
var filterGender = '';
var lastLoadedId = null;
var loadRequest = null;

// Document ready
$(document).ready(function () {
    loadDB(true);
});

// Search a name, the server saves it when the probability is above 50%
$('#search_form').on('submit', function (event) {
    event.preventDefault();

    // NFC: some keyboards and copied text send "ö" as two characters
    var searchName = $('#search_input').val().trim().normalize('NFC');

    $('#search_status').children().prop('hidden', true);

    if (!/^[a-zà-öø-ÿœšž]{3,25}$/i.test(searchName)) {
        showSearchMessage('Enter one first name: letters only (accents are fine), 3 to 25 characters.');
        $('#search_input').trigger('focus');
        return;
    }

    $('#container-loader').prop('hidden', false);
    $('#search_btn').prop('disabled', true);

    $.ajax({
        url: '/Api/api.php',
        method: 'POST',
        data: {
            search: searchName
        }
    })
    .done(function (responseApi) {
        showSearchResult(responseApi);

        if (responseApi.status === 'stored') {
            loadDB(true, responseApi.id - 1);
        }
    })
    .fail(function (error) {
        showSearchMessage(errorMessage(error));
    })
    .always(function () {
        $('#container-loader').prop('hidden', true);
        $('#search_btn').prop('disabled', false);
    });
});

function showSearchResult(result)
{
    var samples = 'based on ' + formatNumber(result.count) + ' records';
    var notes = {
        stored: 'Saved as #' + result.id + ', ' + samples,
        exists: 'Already stored as #' + result.id + ', ' + samples,
        rejected: result.gender
            ? 'Not saved, the probability has to be above 50%'
            : 'Not saved, genderize.io does not know this name'
    };

    $('#data-name').text(result.name);
    $('#data-note').text(notes[result.status]);
    $('#data-gender').text(result.gender || 'Unknown').attr('class', 'gender-badge ' + (result.gender || ''));
    $('#data-probability').text(formatPercent(result.probability) + ' probability');
    $('#search_result').attr('class', 'result ' + (result.gender || '')).prop('hidden', false);
}

function showSearchMessage(message)
{
    $('#search_message').text(message).prop('hidden', false);
}

// Process the next name from the source table
$('#data_loader').on('click', function () {
    var button = $(this).prop('disabled', true).text('Processing…');

    $.ajax({
        url: '/Api/database.php',
        method: 'POST',
        data: {
            process: true
        }
    })
    .done(function (response) {
        showProcessed(response);

        if (response.saved > 0) {
            // The new records are the last ones, so anything above the previous newest id is new
            loadDB(true, newestId());
        }
    })
    .fail(function (error) {
        $('#process_status').text(errorMessage(error));
    })
    .always(function () {
        button.prop('disabled', false).text('Process next name');
    });
});

function showProcessed(response)
{
    var labels = {stored: 'stored', exists: 'already stored', rejected: 'rejected'};
    var status = $('#process_status').empty();

    if (response.source) {
        var list = $('<ul>');

        $.each(response.parts, function (index, part) {
            $('<li>').addClass(part.status).text(part.name + ': ' + labels[part.status]).appendTo(list);
        });

        status.append($('<div>').text(response.source), list);
    } else if (response.skipped === 0) {
        status.text('The whole source table is processed.');
    }

    if (response.skipped > 0) {
        $('<div>').addClass('hint mt-1')
            .text('Skipped ' + response.skipped + ' with nothing new to look up.')
            .appendTo(status);
    }
}

// Filter by gender
$('#gender_filter').on('click', 'button', function () {
    filterGender = $(this).data('gender');
    $('#gender_filter button').attr('aria-pressed', 'false');
    $(this).attr('aria-pressed', 'true');
    $('#export_link').attr('href', '/export' + (filterGender ? '?gender=' + filterGender : ''));
    loadDB(true);
});

$('#load_more').on('click', function () {
    loadDB();
});

// Database data loader: the first page on init, otherwise the next one.
// Records with an id above highlightAfter are marked as new.
function loadDB(init = false, highlightAfter = Infinity)
{
    if (loadRequest) {
        loadRequest.abort();
    }

    if (init) {
        lastLoadedId = null;
        showPlaceholders();
    }

    $('#load_more').prop('disabled', true);

    loadRequest = $.ajax({
        url: '/Api/database.php',
        method: 'POST',
        data: {
            gender: filterGender,
            before: lastLoadedId
        }
    })
    .done(function (response) {
        var tbody = $('#tbody_data');

        if (init) {
            tbody.empty();
        }

        $.each(response.data, function (index, element) {
            tbody.append(nameRow(element).toggleClass('is-new', element.id > highlightAfter));
            lastLoadedId = element.id;
        });

        var shown = tbody.children().length;

        $('#names_total').text(formatNumber(response.total) + (response.total === 1 ? ' name' : ' names'));
        $('#names_showing').text(shown ? 'Showing ' + shown + ' of ' + formatNumber(response.total) + ', newest first' : '');
        $('#names_empty').prop('hidden', shown > 0);
        $('#load_more').prop('hidden', !response.hasMore);
    })
    .fail(function (error) {
        // Replaced by a newer request
        if (error.statusText === 'abort') {
            return;
        }

        if (init) {
            $('#tbody_data').empty();
        }

        $('#names_showing').text(errorMessage(error));
    })
    .always(function () {
        $('#load_more').prop('disabled', false);
    });
}

// The values are set as text, never as HTML
function nameRow(element)
{
    var percent = formatPercent(element.probability);
    var bar = $('<div class="bar" aria-hidden="true">').append($('<span>').css('width', percent));

    return $('<tr>').append(
        $('<td class="col-id">').text(element.id),
        $('<th scope="row">').text(element.firstName),
        $('<td>').append($('<span class="gender-badge">').addClass(element.gender).text(element.gender)),
        $('<td>').append($('<div class="probability">').append(bar, $('<span class="value">').text(percent))),
        $('<td class="col-count text-end">').text(formatNumber(element.counter))
    );
}

function showPlaceholders()
{
    var row = '<tr class="placeholder-glow" aria-hidden="true">' +
        '<td class="col-id"><span class="placeholder col-8"></span></td>' +
        '<th><span class="placeholder col-6"></span></th>' +
        '<td><span class="placeholder col-6"></span></td>' +
        '<td><span class="placeholder col-10"></span></td>' +
        '<td><span class="placeholder col-8"></span></td></tr>';

    $('#names_empty').prop('hidden', true);
    $('#tbody_data').html(row.repeat(6));
}

function newestId()
{
    return Number($('#tbody_data .col-id').first().text()) || 0;
}

function formatPercent(probability)
{
    return Math.round(probability * 100) + '%';
}

function formatNumber(number)
{
    return Number(number).toLocaleString('en');
}

function errorMessage(error)
{
    return (error.responseJSON && error.responseJSON.message) || 'Something went wrong, please try again.';
}
