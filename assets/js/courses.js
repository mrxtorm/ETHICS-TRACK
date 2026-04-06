(function(){
    'use strict';

    const coursesByDept = {
        "College of Sciences (COS)": [
            "Bachelor of Science in Computer Science",
            "Bachelor of Science in Environmental Science"
        ],
        "College of Teacher Education (CTE)": [
            "Bachelor of Elementary Education",
            "Bachelor of Secondary Education - English",
            "Bachelor of Secondary Education - Filipino",
            "Bachelor of Secondary Education - Mathematics",
            "Bachelor of Secondary Education - Science"
        ],
        "College of Business and Management (CBM)": [
            "Bachelor of Science in Hospitality Management",
            "Bachelor of Science in Office Administration"
        ],
        "College of Fisheries and Marine Sciences (CFMS)": [
            "Bachelor of Science in Fisheries",
            "Bachelor of Science in Marine Biology"
        ],
        "School of Advanced Studies (SAS)": [
            "Masters in Education major in Educational Management"
        ]
    };

    function populateCourseOptions(departmentValue, courseSelect, preserveSelected) {
        // clear existing
        while (courseSelect.firstChild) courseSelect.removeChild(courseSelect.firstChild);
        const defaultOpt = document.createElement('option');
        defaultOpt.value = '';
        defaultOpt.textContent = 'Select Course';
        courseSelect.appendChild(defaultOpt);

        if (!departmentValue || !coursesByDept[departmentValue]) return;

        const list = coursesByDept[departmentValue];
        list.forEach(function(c) {
            const opt = document.createElement('option');
            opt.value = c;
            opt.textContent = c;
            courseSelect.appendChild(opt);
        });

        if (preserveSelected) {
            courseSelect.value = preserveSelected;
        }
    }

    function wireDepartmentCoursePair(deptSelect, courseSelect) {
        // initialize
        populateCourseOptions(deptSelect.value, courseSelect, courseSelect.getAttribute('data-selected'));
        deptSelect.addEventListener('change', function() {
            populateCourseOptions(deptSelect.value, courseSelect);
        });
    }

    document.addEventListener('DOMContentLoaded', function(){
        // find all department/course pairs by name
        const deptSelects = document.querySelectorAll('select[name="department"]');
        deptSelects.forEach(function(deptSelect){
            // try to find a course select in same form/modal
            const root = deptSelect.closest('form') || document;
            const courseSelect = root.querySelector('select[name="course"]');
            if (courseSelect) {
                wireDepartmentCoursePair(deptSelect, courseSelect);
            }
        });
    });
})();
