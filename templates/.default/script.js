$('#widget-filter').ready(function () {
    $('#uiToolbarContainer').after($('#widget-filter'));
    $('#widget-filter').show();

    $('[name="CALL_DURATION"]').attr('type', 'number');
});

BX.ready(function () {
    $('body').on('click', '#popup-window-content-widgets_filter_search_container .main-ui-filter-find', function () {
        setTimeout(function () {
            document.location.href = '/crm/start/';
        }, 1000);
    });

    $('.main-ui-search').on('click', function () {
        setTimeout(function () {
            document.location.href = '/crm/start/';
        }, 1000);
    });

    $('.widgets-list-show-btn').on('click', function () {
        if ($(this).data('shown') == 'Y') {
            $(this).html('Показать все');
            $(this).data('shown', 'N');
        } else {
            $(this).data('shown', 'Y');
            $(this).html('Скрыть');
        }
        $(this).parent().find('.widget-list .slide-toggle').slideToggle();
    });
});


$(
    function () {
        let ajaxUrl = "/ajax/saveWidgetVisibility.php"

        $(".widgetselectbutton").click(function () {
            //console.log($(this).offset().left,$(this).offset().top);
            $(".widgetselect").css({
                left: $(".widgetselectbutton").offset().left - $(".widgetselect").width() + $(".widgetselectbutton").width() + "px",
                top: $(".widgetselectbutton").offset().top + $(".widgetselectbutton").height() - 10 + "px"
            })

            $(".widgetselect").toggle();


        })

        $(".widgetvisibilitysend").click(function () {
            let datatosend = Array();
            $(".showwidgetflag").each(function () {
                if (!$(this).is(':checked')) {
                    datatosend.push($(this).val());
                }
                ``
            })
            fetch(ajaxUrl + "?data=" + datatosend.join(",")).then(accept => {
                window.location.reload()
            });
        })

        let sortOrder = false
        let lastSort = "";
        let firstSort=true;
        let sortBy
        $(".sort-option").click(function () {
            sortBy = $(this).data("sort");

            if ($('.widgets-list-show-btn').data('shown') != 'Y') {
                $('.widgets-list-show-btn').click();
            }

            const datId  = $(this).data("id")
            if (sortOrder === false) sortOrder = $('#widget_data_' + datId).data("sort-type") === "asc" ? 1 : -1;

            $(".sort-option").removeClass("selected");
            $(".sort-option").removeClass("up");
            $(".sort-option").removeClass("down");
            $(this).addClass("selected");

            if (sortBy == lastSort ||firstSort ) {
                sortOrder = sortOrder * -1
                firstSort=false;
            } else {
                sortOrder = -1
            }


            $(this).addClass(sortOrder < 0 ? "down" : "up");
            lastSort = sortBy;
            $('#widget_data_' + datId + ' .widget-list-item').sort(function (a, b) {
                return parseFloat($(a).data(sortBy)) * sortOrder - parseFloat($(b).data(sortBy)) * sortOrder;
            }).appendTo('#widget_data_' + datId);
            fetch("/ajax/Widgets_setOrder.php?sortby=" + sortBy + "&sorttype=" + (sortOrder < 0 ? "desc" : "asc") + "&dataid=" + datId)
        })
    }
)


