(function() {
    'use strict';
    const criticalFunctions = [
        'switchGroup', 'copyMessageText', 'editMessage', 'deleteMessage',
        'sendHeartbeat', 'startHeartbeat'
    ];
    criticalFunctions.forEach(funcName => {
        if (typeof window[funcName] !== 'function') {
            console.error(`MISSING FUNCTION: ${funcName}`);
        }
    });
    window.addEventListener('load', function() {
        console.log('Page loaded, re-checking event listeners...');
        const dropdownBtns = document.querySelectorAll('.action-menu-btn');
        console.log(`Found ${dropdownBtns.length} dropdown buttons`);
        const groupBtns = document.querySelectorAll('.group-item');
        console.log(`Found ${groupBtns.length} group buttons`);
        groupBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const groupType = this.dataset.group;
                console.log(`Switching to group: ${groupType}`);
                if (typeof switchGroup === 'function') {
                    switchGroup(groupType);
                } else {
                    console.error('switchGroup function not found!');
                }
            });
        });
    });
    window.addEventListener('error', function(e) {
        console.error('JavaScript Error:', e.message, 'at', e.filename, 'line', e.lineno);
    });
    console.log('âœ… Feedback debug helper loaded');
})();
