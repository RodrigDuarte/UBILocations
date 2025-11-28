$(document).ready(function() {
    $(".search input").on("input", function() {
        var search = $(this).val().toLowerCase();

        $(".accordion_item").each(function() {
            var text = $(this).find(".accordion_header").text().toLowerCase();

            if (text.indexOf(search) == -1) {
                $(this).hide();
            } else {
                $(this).show();
            }
        });
    });
});
