const goalForm = document.querySelector('.goal-form');
if (goalForm) {
    const stylePicker = goalForm.elements.style;
    const gradePicker = goalForm.elements.grade;
    const statusPicker = goalForm.elements.status;
    const achievedDate = goalForm.elements.achievedDate;
    const achievedField = goalForm.querySelector('.goal-achieved-date');

    function updateGradeOptions() {
        const scale = stylePicker.value === 'boulder' ? 'boulder' : 'route';
        const selectedOption = gradePicker.selectedOptions[0];
        for (const group of gradePicker.querySelectorAll('optgroup[data-goal-scale]')) {
            const hidden = group.dataset.goalScale !== scale;
            group.hidden = hidden;
            group.disabled = hidden;
            if (hidden && group.contains(selectedOption)) {
                gradePicker.value = '';
            }
        }
    }

    function updateAchievedDate() {
        const achieved = statusPicker.value === 'achieved';
        achievedField.hidden = !achieved;
        achievedDate.disabled = !achieved;
        achievedDate.required = achieved;
    }

    stylePicker.addEventListener('change', updateGradeOptions);
    statusPicker.addEventListener('change', updateAchievedDate);
    updateGradeOptions();
    updateAchievedDate();
}
