$(document).ready(function() {
    $(".search input").on("input", function() {
        var search = $(this).val().toLowerCase();

        $(this).parent().parent().find(".admin_list_item").each(function() {
            var text = $(this).text().toLowerCase();

            if (text.indexOf(search) == -1) {
                $(this).hide();
            } else {
                $(this).show();
            }
        });
    });
});