$(document).ready(function() {
    var animation = false;

        $(".swap").click(function() {
            if ($(this).hasClass("rotate") || animation) return;

            animation = true;

            $(this).addClass("rotate");

            var start_cell = $(".insert").find(".start_cell");
            var end_cell = $(".insert").find(".end_cell");
            var reverse = $("input=[name=reverse]").val() == "true";

            if (reverse) {
                end_cell.children("p").fadeOut(100);
                start_cell.children("select").fadeOut(100);
                start_cell.children("select").prop("disabled", true);

                setTimeout(function() {
                    start_cell.children("p").fadeIn(100);
                    end_cell.children("select").fadeIn(100);
                    end_cell.children("select").prop("disabled", false);
                }, 100);
            } else {
                start_cell.children("p").fadeOut(100);
                end_cell.children("select").fadeOut(100);
                end_cell.children("select").prop("disabled", true);

                setTimeout(function() {
                    end_cell.children("p").fadeIn(100);
                    start_cell.children("select").fadeIn(100);
                    start_cell.children("select").prop("disabled", false);
                }, 100);
            }

            $("input=[name=reverse]").val(reverse ? "false" : "true");

            setTimeout(function() {
                $(".swap").removeClass("rotate");
                animation = false;
            }, 200);
        });
});
