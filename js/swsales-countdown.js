/**
 * Frontend JavaScript for countdown timers.
 */

// Logic to build the countdown timer based on sale start or end date.
function getTimeRemaining(endtime) {
	const total = Date.parse(endtime) - Date.parse(new Date());
	const seconds = Math.floor((total / 1000) % 60);
	const minutes = Math.floor((total / 1000 / 60) % 60);
	const hours = Math.floor((total / (1000 * 60 * 60)) % 24);
	const days = Math.floor(total / (1000 * 60 * 60 * 24));
	return {
		total,
		days,
		hours,
		minutes,
		seconds
	};
}

function initializeClock(id, endtime) {
	const clock = document.getElementById(id);
	const daysSpan = clock.querySelector('.swsalesDays');
	const hoursSpan = clock.querySelector('.swsalesHours');
	const minutesSpan = clock.querySelector('.swsalesMinutes');
	const secondsSpan = clock.querySelector('.swsalesSeconds');

	function updateClock() {
		const t = getTimeRemaining(endtime);

		daysSpan.innerHTML = t.days;
		hoursSpan.innerHTML = ('0' + t.hours).slice(-2);
		minutesSpan.innerHTML = ('0' + t.minutes).slice(-2);
		secondsSpan.innerHTML = ('0' + t.seconds).slice(-2);

		if (t.total <= 0) {
		  clearInterval(timeinterval);
		}
	}

	updateClock();
	const timeinterval = setInterval(updateClock, 1000);
}

// Start every countdown timer on the page.
function swsales_start_countdown_timers() {
	document.querySelectorAll( '.swsales_countdown_timer[data-countdown-to]' ).forEach( function( timer ) {
		initializeClock( timer.id, timer.getAttribute( 'data-countdown-to' ) );
	} );
}

if ( 'loading' === document.readyState ) {
	document.addEventListener( 'DOMContentLoaded', swsales_start_countdown_timers );
} else {
	swsales_start_countdown_timers();
}
