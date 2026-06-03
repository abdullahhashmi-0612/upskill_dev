
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.
/**
 * Learner course progress report page.
 *
 * @package     local_innovatreports
 * @author      Yogesh Shirsath
 * @copyright   2022 Wisdmlabs <support@wisdmlabs.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define('local_innovatreports/reports/learnercourseprogress', [
    'jquery',
    'core/ajax',
    'core/notification',
    'local_innovatreports/common',
    'local_innovatreports/defaultconfig',
    'local_innovatreports/select2',
    'local_innovatreports/flatpickr'
], function (
    $,
    ajax,
    Notification,
    common,
    CFG
) {

    /**
     * Selector
     */
    var SELECTOR = {
        PAGE: '#learnercourseprogress',
        SEARCH: '#learnercourseprogress .table-search-input input',
        LENGTH: '#learnercourseprogress .length-select',
        LEARNER: '#learnercourseprogress .student-select',
        SUMMARY: '#learnercourseprogress .summary-card',
        TABLE: '#learnercourseprogress table',
        FORMFILTER: '#learnercourseprogress .download-links [name="filter"]',
        DATE: '.innovatreports-calendar',
        DATEMENU: '.innovatreports-calendar + .dropdown-menu',
        DATEITEM: '.innovatreports-calendar + .dropdown-menu .dropdown-item',
        DATEPICKER: '.innovatreports-calendar + .dropdown-menu .dropdown-calendar',
        DATEPICKERINPUT: '.innovatreports-calendar + .dropdown-menu .flatpickr'
    };

    /**
     * Flat picker object.
     */
    let flatpickr = null;

    /**
     * Datatable object.
     */
    var dataTable = null;

    /**
     * Filter object.
     */
    var filter = {
        enrolment: 'all',
        dir: $('html').attr('dir')
    };

    /**
     * All promises.
     */
    var PROMISE = {
        /**
         * Get learner course progress table data based on filters.
         * @param {Object} filter Filter data
         * @returns {PROMISE}
         */
        GET_DATA: function (filter) {
            return $.ajax({
                url: CFG.requestUrl,
                type: CFG.requestType,
                dataType: CFG.requestDataType,
                data: {
                    action: 'get_learnercourseprogress_data',
                    secret: M.local_innovatreports.secret,
                    lang: $('html').attr('lang'),
                    data: JSON.stringify(filter)
                },
            });
        },
        /**
         * Get summary card data.
         *
         * @param   {Integer}   courseid    Course id
         * @param   {String}    cohortid   Cohort id all/id
         * @param   {String}    groupid   group id all/id
         * @returns {PROMISE}
         */
        GET_SUMMARY_CARD_DATA: function (filter) {
            return ajax.call([{
                methodname: 'local_innovatreports_get_summary_card_data',
                args: {
                    report: "\\local_innovatreports\\reports\\learnercourseprogress",
                    filters: JSON.stringify(filter)
                }
            }], false)[0];
        }
    }

    /**
     * Initialize datable.
     */
    function initializeDatatable() {
        common.loader.show(SELECTOR.PAGE);

        if (!learner) {
            // Updated export filter values.
            filter.dir = $('html').attr('dir');
            $(SELECTOR.FORMFILTER).val(JSON.stringify(filter));
        }
        let statuses = [
            `<span class="danger-tag">${M.util.get_string('notyetstarted', 'core_completion')}</span>`,
            `<span class="success-tag">${M.util.get_string('completed', 'core_completion')}</span>`,
            `<span class="warning-tag">${M.util.get_string('inprogress', 'core_completion')}</span>`
        ];
        PROMISE.GET_DATA(filter)
            .done(function (response) {
                if (dataTable !== null) {
                    dataTable.destroy();
                    dataTable = null;
                }
                let never = M.util.get_string('never', 'local_innovatreports');
                dataTable = $(SELECTOR.TABLE).DataTable({
                    data: response,
                    paging: true,
                    deferRendering: true,
                    columnDefs: [
                        { className: "fixed-column", targets: 0 },
                        { className: "text-left", targets: [0, 1] },
                        { className: "text-center", targets: "_all" }
                    ],
                    columns: [
                        {
                            data: "course",
                            render: function (data) {
                                return '<span class="ed-reports-large-column">' + data + '</span>';
                            },
                            width: "12rem"
                        },
                        {
                            data: "status",
                            render: function (data) {
                                return statuses[data];
                            },
                            width: "4rem"
                        },
                        {
                            data: "enrolledon",
                            render: function (data) {
                                return `<span class="d-none">${data}</span>` +
                                    (data == 0 ? '-' : common.formatDate(new Date(data * 1000), "d MMM yyyy"));
                            },
                            width: "10rem"
                        },
                        {
                            data: "completedon",
                            render: function (data) {
                                return `<span class="d-none">${data}</span>` +
                                    (data == 0 ? '-' : common.formatDate(new Date(data * 1000), "d MMM yyyy"));
                            },
                            width: "10rem"
                        },
                        {
                            data: "lastaccess",
                            render: function (data) {
                                return `<span class="d-none">${data}</span>` +
                                    (data == 0 ? never : common.formatDate(new Date(data * 1000), "d MMM yyyy hh:mm TT").substring(0, 11) + '<br>' + common.formatDate(new Date(data * 1000), "d MMM yyyy hh:mm TT").substring(11, 20));
                            },
                            width: "10rem"
                        },
                        { data: 'progress' },
                        { data: "grade" },
                        { data: "totalactivities", width: "5rem" },
                        { data: "completedactivities", width: "6rem" },
                        { data: "attemptedactivities", width: "6rem" },
                        { data: "visits" },
                        {
                            data: "timespent",
                            render: function (data) {
                                return common.timeFormatter(data);
                            }
                        }
                    ],
                    dom: '<"innovatreports-table"i<t><"table-pagination"p>>',
                    language: {
                        info: M.util.get_string('tableinfo', 'local_innovatreports'),
                        infoEmpty: M.util.get_string('infoempty', 'local_innovatreports'),
                        emptyTable: M.util.get_string('emptytable', 'local_innovatreports'),
                        zeroRecords: M.util.get_string('zerorecords', 'local_innovatreports'),
                        paginate: {
                            previous: " ",
                            next: " "
                        }
                    },
                    drawCallback: function () {
                        common.stylePaginationButton(this);
                        common.loader.hide(SELECTOR.PAGE);
                    }
                });
                dataTable.columns(0).search($(SELECTOR.SEARCH).val());
                dataTable.page.len($(SELECTOR.LENGTH).val()).draw();
            })
            .fail(function (ex) {
                Notification.exception(ex);
                common.loader.hide(SELECTOR.PAGE);
            });
    }

    /**
     * After Select Custom date get active users details.
     */
    function customDateSelected() {
        let date = $(SELECTOR.DATEPICKERINPUT).val(); // Y-m-d format
        let dateAlternate = $(SELECTOR.DATEPICKERINPUT).next().val().replace("to", "-"); // d M Y format
        // RTL support
        // Split string in 2 parts
        let stringarr = dateAlternate.split('-');
        // Formating date for rtl
        if (filter.dir == 'rtl') {
            // format for rtl : yyyy mm dd
            let startdate = stringarr[0].split(' ');
            let enddate = stringarr[1].split(' ');

            startdate = startdate[2] + ' ' + startdate[1] + ' ' + startdate[0];
            enddate = enddate[3] + ' ' + enddate[2] + ' ' + enddate[1];
            dateAlternate = enddate + '-' + startdate;

            // Making direction ltr for date selector and aligning text to right
            $(SELECTOR.DATE).css({ 'direction': 'ltr', 'text-align': 'right' });
            $(SELECTOR.DATEPICKERINPUT).css({ 'direction': 'ltr', 'text-align': 'right' });
        }

        $(SELECTOR.DATEPICKERINPUT).next().val(dateAlternate);
        /* If correct date is not selected then return false */
        if (!date.includes(" to ")) {
            flatpickr.clear();
            return;
        }

        // Set active class to custom date selector item.
        $(SELECTOR.DATEITEM).removeClass('active');
        $(SELECTOR.DATEITEM + '.custom').addClass('active');

        // Show custom date to dropdown button.
        $(SELECTOR.DATE).html(dateAlternate);

        filter.enrolment = date;

        // Fetching summary card data here
        PROMISE.GET_SUMMARY_CARD_DATA(filter)
            .done(function (response) {
                response = JSON.parse(response);
                common.refreshSummarycard('group', response, SELECTOR.SUMMARY, function () {
                    //     initializeDatatable();
                });
            });

        initializeDatatable();
        common.updateTimeLabel(date);
    }

    /**
     * Initialize
     */
    function init() {

        // Show time period in table info.
        common.updateTimeLabel('all');

        if (!learner) {
            filter = JSON.parse($(SELECTOR.FORMFILTER).val());
        }

        $(SELECTOR.PAGE).find('.singleselect').select2();

        flatpickr = $(SELECTOR.DATEPICKERINPUT).flatpickr({
            mode: 'range',
            altInput: true,
            altFormat: "d M Y",
            dateFormat: "Y-m-d",
            maxDate: "today",
            appendTo: $(SELECTOR.DATEPICKER).get(0),
            onOpen: function () {
                $(SELECTOR.DATEMENU).addClass('withcalendar');
                setTimeout(function () {
                    if ($(SELECTOR.DATEMENU).offset().left < $(SELECTOR.PAGE).parent().offset().left) {
                        $(SELECTOR.DATEMENU).css('left', $(SELECTOR.DATEMENU).closest('.filter-selector').css('padding-left'));
                    }
                }, 500);
            },
            onChange: function () {
                if ($(SELECTOR.DATEMENU).offset().left < $(SELECTOR.PAGE).parent().offset().left) {
                    $(SELECTOR.DATEMENU).css('left', $(SELECTOR.DATEMENU).closest('.filter-selector').css('padding-left'));
                }
            },
            onClose: function () {
                $(SELECTOR.DATEMENU).removeClass('withcalendar');
                customDateSelected();
            }
        });

        /* Date selector listener */
        $('body').on('click', SELECTOR.DATEITEM + ":not(.custom)", function () {
            // Set custom selected item as active.
            $(SELECTOR.DATEITEM).removeClass('active');
            $(this).addClass('active');

            // Show selected item on dropdown button.
            $(SELECTOR.DATE).html($(this).text());

            // Clear custom date.
            flatpickr.clear();

            filter.enrolment = $(this).data('value');

            // Fetching summary card data here
            PROMISE.GET_SUMMARY_CARD_DATA(filter)
                .done(function (response) {
                    response = JSON.parse(response);
                    common.refreshSummarycard('group', response, SELECTOR.SUMMARY, function () {
                        //     initializeDatatable();
                    });
                });

            initializeDatatable();
            common.updateTimeLabel(filter.enrolment);
        });

        if (!learner) {
            // Observer learner change.
            $('body').on('change', SELECTOR.LEARNER, function () {
                filter.learner = $(this).val();
                // Fetching summary card data here
                PROMISE.GET_SUMMARY_CARD_DATA(filter)
                    .done(function (response) {
                        response = JSON.parse(response);
                        common.refreshSummarycard('group', response, SELECTOR.SUMMARY, function () {
                            //     initializeDatatable();
                        });
                    });

                initializeDatatable();
            });
        }

        // Search in table.
        $('body').on('input', SELECTOR.SEARCH, function () {
            dataTable.column(0).search(this.value).draw();
        });

        // Observer length change.
        $('body').on('change', SELECTOR.LENGTH, function () {
            dataTable.page.len(this.value).draw();
        });

        initializeDatatable();
        common.handleSearchInput();

        // Handle report page capability manager.
        common.handleReportCapability();
    }

    return {
        init: function () {
            $(document).ready(function () {
                init();
            });
        }
    };

});
