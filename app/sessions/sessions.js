// Climb Logger -- small dynamic touches for the Sessions screens. Owner: Chenyue.
// Everything still works without JavaScript; this only saves taps.
(function () {
    // Session History: re-run the list as soon as a filter or the sort changes.
    var filters = document.querySelector('form[data-autosubmit]');
    if (filters) {
        filters.addEventListener('change', function () { filters.submit(); });
    }

    // Add Attempt: show which attempt number the chosen problem will get
    // (rule 9 -- the number is filled in for the climber, never typed).
    var problem = document.getElementById('problem');
    var hint = document.getElementById('attempt-number');
    if (problem && hint) {
        var update = function () {
            var option = problem.options[problem.selectedIndex];
            var next = option && option.getAttribute('data-next');
            if (!next) {
                hint.textContent = '';
            } else if (next === '1') {
                hint.textContent = 'First attempt on this problem this session.';
            } else {
                hint.textContent = 'This will be attempt ' + next + ' on this problem this session.';
            }
        };
        problem.addEventListener('change', update);
        update();
    }
}());
