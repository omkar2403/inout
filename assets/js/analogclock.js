(function() {
  var clockEl = document.getElementsByClassName('analogclock')[0];
  if (!clockEl) {
    return;
  }

  for (var i = 1; i < 60; i++) {
    var line = document.createElement('div');
    line.className = 'cdiallines';
    line.style.transform = 'rotate(' + (6 * i) + 'deg)';
    clockEl.appendChild(line);
  }

  var weekday = [
    'Sunday', 'Monday', 'Tuesday', 'Wednesday',
    'Thursday', 'Friday', 'Saturday'
  ];

  function updateAnalogClock() {
    var d = new Date();
    var h = d.getHours();
    var m = d.getMinutes();
    var s = d.getSeconds();
    var date = d.getDate();
    var month = d.getMonth() + 1;
    var year = d.getFullYear();

    var hDeg = h * 30 + m * (360 / 720);
    var mDeg = m * 6 + s * (360 / 3600);
    var sDeg = s * 6;

    var hEl = document.querySelector('.chour-hand');
    var mEl = document.querySelector('.cminute-hand');
    var sEl = document.querySelector('.csecond-hand');
    var dateEl = document.querySelector('.cdate');
    var dayEl = document.querySelector('.cday');

    if (!hEl || !mEl || !sEl || !dateEl || !dayEl) {
      return;
    }

    var dayStr = date < 10 ? '0' + date : String(date);
    var monthStr = month < 10 ? '0' + month : String(month);

    hEl.style.transform = 'rotate(' + hDeg + 'deg)';
    mEl.style.transform = 'rotate(' + mDeg + 'deg)';
    sEl.style.transform = 'rotate(' + sDeg + 'deg)';
    dateEl.textContent = dayStr + '/' + monthStr + '/' + year;
    dayEl.textContent = weekday[d.getDay()];
  }

  updateAnalogClock();
  setInterval(updateAnalogClock, 1000);
})();
