<style>
  /* 🌟 Custom Modern Flatpickr Calendar Styling */
  .flatpickr-calendar {
    border-radius: 16px !important;
    box-shadow: 0 20px 45px rgba(0, 0, 0, 0.18), 0 4px 12px rgba(0,0,0,0.08) !important;
    border: 1px solid rgba(0, 0, 0, 0.08) !important;
    font-family: inherit !important;
    padding: 0 0 10px 0 !important;
    background: #ffffff !important;
    overflow: hidden !important;
  }
  .flatpickr-calendar .flatpickr-months {
    background: linear-gradient(135deg, #111827 0%, #1e293b 100%) !important;
    padding: 10px 8px !important;
    position: relative !important;
    border-radius: 14px 14px 0 0 !important;
  }
  .flatpickr-calendar .flatpickr-month {
    color: #ffffff !important;
    fill: #ffffff !important;
    height: 40px !important;
  }
  .flatpickr-calendar .flatpickr-current-month {
    padding-top: 4px !important;
    font-size: 15px !important;
    color: #ffffff !important;
  }
  .flatpickr-calendar .flatpickr-current-month .flatpickr-monthDropdown-months,
  .flatpickr-calendar .flatpickr-current-month input.cur-year {
    color: #ffffff !important;
    font-weight: 700 !important;
    font-size: 15px !important;
  }
  .flatpickr-calendar .flatpickr-current-month .flatpickr-monthDropdown-months {
    background: #111827 !important;
  }
  .flatpickr-calendar .flatpickr-prev-month,
  .flatpickr-calendar .flatpickr-next-month {
    color: #E6B04A !important;
    fill: #E6B04A !important;
    padding: 8px !important;
    border-radius: 8px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
  }
  .flatpickr-calendar .flatpickr-prev-month:hover,
  .flatpickr-calendar .flatpickr-next-month:hover {
    background: rgba(255, 255, 255, 0.15) !important;
    color: #ffffff !important;
    fill: #ffffff !important;
  }
  .flatpickr-calendar .flatpickr-weekdays {
    background: #0f172a !important;
    padding: 4px 0 !important;
  }
  .flatpickr-calendar span.flatpickr-weekday {
    color: #E6B04A !important;
    font-weight: 700 !important;
    font-size: 12px !important;
    letter-spacing: 0.5px !important;
  }
  .flatpickr-calendar .flatpickr-days {
    padding: 8px 10px 4px 10px !important;
  }
  .flatpickr-calendar .dayContainer {
    justify-content: space-around !important;
  }
  .flatpickr-calendar .flatpickr-day {
    border-radius: 8px !important;
    font-weight: 500 !important;
    color: #1e293b !important;
    height: 38px !important;
    line-height: 38px !important;
    max-width: 38px !important;
    margin: 2px !important;
    font-size: 13.5px !important;
  }
  .flatpickr-calendar .flatpickr-day.selected, 
  .flatpickr-calendar .flatpickr-day.startRange, 
  .flatpickr-calendar .flatpickr-day.endRange {
    background: linear-gradient(135deg, #B87333 0%, #d48b48 100%) !important;
    border-color: #B87333 !important;
    color: #ffffff !important;
    font-weight: 700 !important;
    box-shadow: 0 4px 12px rgba(184, 115, 51, 0.4) !important;
  }
  .flatpickr-calendar .flatpickr-day.inRange {
    background: rgba(184, 115, 51, 0.15) !important;
    border-color: transparent !important;
    color: #8c531b !important;
  }
  .flatpickr-calendar .flatpickr-day.today {
    border-color: #E6B04A !important;
    background: rgba(230, 176, 74, 0.12) !important;
    font-weight: 700 !important;
  }
  .flatpickr-calendar .flatpickr-day:hover:not(.selected):not(.startRange):not(.endRange) {
    background: rgba(230, 176, 74, 0.25) !important;
    border-color: transparent !important;
    color: #111827 !important;
  }
  .flatpickr-calendar:before, .flatpickr-calendar:after {
    display: none !important;
  }
</style>
