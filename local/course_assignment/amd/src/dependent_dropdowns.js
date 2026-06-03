define(['jquery'], function($) {

    return {
        init: function() {

            const category = $('#id_categoryid');
            const course = $('#id_courseid');

            category.on('change', function() {
                let catid = $(this).val();
                if (!catid || catid == 0) {
                    course.html('<option value="0">--- Select Course ---</option>');
                    return;
                }

                $.ajax({
                    url: M.cfg.wwwroot + '/local/course_assignment/get_courses.php',
                    method: 'GET',
                    data: { categoryid: catid },
                    success: function(response) {
                        let data = JSON.parse(response);
                        course.empty();

                        if (data.length === 0) {
                            course.append('<option value="0">No courses available</option>');
                            return;
                        }

                        course.append('<option value="0">--- Select Course ---</option>');
                        data.forEach(function(c) {
                            course.append('<option value="' + c.id + '">' + c.name + '</option>');
                        });
                    }
                });
            });

        }
    };
});
