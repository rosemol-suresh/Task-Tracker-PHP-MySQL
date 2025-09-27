// =================================================================
// Existing Code
// =================================================================

// enable tooltips everywhere
const tooltipTriggerList = document.querySelectorAll(
  '[data-bs-toggle="tooltip"]'
);
const tooltipList = [...tooltipTriggerList].map(
  (tooltipTriggerEl) => new bootstrap.Tooltip(tooltipTriggerEl)
);

$(document).ready(function() {
    $('.select2').select2();
});

// --- Daily View Daterangepicker ---
// $(function () {
//   var start = moment().subtract(29, "days");
//   var end = moment();

//   function cb(start, end) {
//     $("#daterange input").val(
//       start.format("ddd, MMM D, YYYY") + " - " + end.format("ddd, MMM D, YYYY")
//     );
//   }

//   $("#daterange input").daterangepicker(
//     {
//       startDate: start,
//       endDate: end,
//       locale: {
//         format: "ddd, MMM D, YYYY",
//       },
//       ranges: {
//         Today: [moment(), moment()],
//         Yesterday: [moment().subtract(1, "days"), moment().subtract(1, "days")],
//         "Last 7 Days": [moment().subtract(6, "days"), moment()],
//         "Last Week": [
//           moment().subtract(1, "weeks").startOf("week"),
//           moment().subtract(1, "weeks").endOf("week"),
//         ],
//         "Last 2 Weeks": [
//           moment().subtract(2, "weeks").startOf("week"),
//           moment().subtract(1, "weeks").endOf("week"),
//         ],
//         "This Month": [moment().startOf("month"), moment().endOf("month")],
//         "Last Month": [
//           moment().subtract(1, "month").startOf("month"),
//           moment().subtract(1, "month").endOf("month"),
//         ],
//       },
//       linkedCalendars: false,
//       autoUpdateInput: false,
//       showCustomRangeLabel: false,
//       alwaysShowCalendars: true,
//       cancelClass: "btn-secondary",
//     },
//     cb
//   );
//   cb(start, end);

//   $("#daterange input").on("show.daterangepicker", function (ev, picker) {
//     var $container = picker.container;
//     var $ranges = $container.find(".ranges");
//     var $buttons = $container.find(".drp-buttons");
//     if ($ranges.length && $buttons.length) {
//       $buttons.appendTo($ranges);
//     }
//   });
// });

// =================================================================
// Updated Code for the Weekly Timesheet Grid
// =================================================================

// --- Weekly View Daterangepicker and Table ---
// $(function () {
//   // Set Monday as the first day of the week for all calculations
//   moment.updateLocale("en", { week: { dow: 1 } });

//   // State variables to keep track of the current week
//   let currentWeeklyStart, currentWeeklyEnd;

//   // --- NEW: Color palette and helper function to get a consistent color for a project ---
//   const colorPalette = [
//     "#4A90E2",
//     "#50E3C2",
//     "#F5A623",
//     "#9013FE",
//     "#7ED321",
//     "#D0021B",
//     "#BD10E0",
//   ];
//   function getColorForString(str) {
//     let hash = 0;
//     for (let i = 0; i < str.length; i++) {
//       hash = str.charCodeAt(i) + ((hash << 5) - hash);
//     }
//     const index = Math.abs(hash % colorPalette.length);
//     return colorPalette[index];
//   }

//   // Mock data for the weekly grid.
//   const MOCK_PROJECT_DATA = {
//     "Website Redesign": {
//       "2025-09-08": "8:10:22",
//       "2025-09-09": "7:45:10",
//       "2025-09-10": "8:05:00",
//       "2025-09-11": "4:30:50",
//       "2025-09-12": "9:31:14",
//     },
//     "Mobile App Dev": {
//       "2025-09-08": "5:15:00",
//       "2025-09-10": "3:00:00",
//       "2025-09-12": "6:11:30",
//     },
//   };

//   // --- Function to disable/enable the next arrow button ---
//   function updateArrowButtonsState() {
//     if (currentWeeklyEnd && currentWeeklyEnd.isSameOrAfter(moment(), "day")) {
//       $("#next-week-btn").prop("disabled", true);
//     } else {
//       $("#next-week-btn").prop("disabled", false);
//     }
//   }

//   /**
//    * Renders the weekly time grid table based on a date range.
//    * @param {Date} startDate
//    * @param {Date} endDate
//    */
//   function renderWeeklyGrid(startDate, endDate) {
//     // This function's implementation remains the same
//     const days = ["MON", "TUE", "WED", "THU", "FRI", "SAT", "SUN"];
//     const tableHead = document.querySelector("#weekly-time-grid thead");
//     const tableBody = document.querySelector("#weekly-time-grid tbody");
//     if (!tableHead || !tableBody) return;
//     tableHead.innerHTML = "<tr><th>Project</th></tr>";
//     tableBody.innerHTML = "";
//     const dateHeaders = [];
//     const headerRow = tableHead.querySelector("tr");
//     for (
//       let dt = new Date(startDate);
//       dt <= endDate;
//       dt.setDate(dt.getDate() + 1)
//     ) {
//       dateHeaders.push(new Date(dt));
//       const th = document.createElement("th");
//       const dayName = days[(dt.getDay() + 6) % 7];
//       const monthName = moment(dt).format("MMM").toUpperCase();
//       th.innerHTML = `
//           <div class="date-header-container">
//             <div class="date-number-left">${dt.getDate()}</div>
//             <div class="date-details-right">
//               <div class="day-name-top">${dayName}</div>
//               <div class="month-name-bottom">${monthName}</div>
//             </div>
//           </div>
//         `;
//       headerRow.appendChild(th);
//     }
//     headerRow.innerHTML += `<th class="total-col">Total</th>`;
//     for (const projectName in MOCK_PROJECT_DATA) {
//       const row = document.createElement("tr");
//       const firstLetter = projectName.charAt(0).toUpperCase();
//       const projectColor = getColorForString(projectName);
//       let rowHTML = `
//           <td>
//             <div class="project-cell-content">
//               <div class="project-initial-circle" style="background-color: ${projectColor};">
//                 ${firstLetter}
//               </div>
//               <span>${projectName}</span>
//             </div>
//           </td>
//         `;
//       let totalSeconds = 0;
//       dateHeaders.forEach((date) => {
//         const dateKey = moment(date).format("YYYY-MM-DD");
//         const time = MOCK_PROJECT_DATA[projectName][dateKey] || "-";
//         rowHTML += `<td>${time}</td>`;
//         if (time !== "-") {
//           const parts = time.split(":").map(Number);
//           totalSeconds += parts[0] * 3600 + parts[1] * 60 + parts[2];
//         }
//       });
//       const h = Math.floor(totalSeconds / 3600);
//       const m = Math.floor((totalSeconds % 3600) / 60);
//       const totalFormatted = `${h}h ${m.toString().padStart(2, "0")}m`;
//       rowHTML += `<td class="total-col">${totalFormatted}</td>`;
//       row.innerHTML = rowHTML;
//       tableBody.appendChild(row);
//     }
//   }

//   // --- Initialize the picker for the WEEKLY tab ---
//   const initialDate = moment();

//   $("#weekly-daterange input").daterangepicker(
//     {
//       singleDatePicker: true,
//       // --- THIS IS THE FIX: Prevent the picker from auto-updating the input ---
//       autoUpdateInput: false,
//       startDate: initialDate,
//       maxDate: moment(),
//       locale: {
//         format: "MMM D, YYYY",
//       },
//     },
//     function (start) {
//       const weekStart = start.clone().startOf("week");
//       const weekEnd = start.clone().endOf("week");

//       currentWeeklyStart = weekStart.clone();
//       currentWeeklyEnd = weekEnd.clone();

//       $("#weekly-daterange input").val(
//         weekStart.format("MMM D, YYYY") + " - " + weekEnd.format("MMM D, YYYY")
//       );
//       renderWeeklyGrid(weekStart.toDate(), weekEnd.toDate());

//       updateArrowButtonsState();
//     }
//   );

//   // --- Function to handle date updates from arrows ---
//   function updateWeek(newStart) {
//     const picker = $("#weekly-daterange input").data("daterangepicker");
//     picker.setStartDate(newStart);
//     picker.callback(newStart);
//   }

//   // --- Event listeners for the navigation arrows ---
//   $("#prev-week-btn").on("click", function () {
//     const newStart = currentWeeklyStart.clone().subtract(1, "week");
//     updateWeek(newStart);
//   });

//   $("#next-week-btn").on("click", function () {
//     const newStart = currentWeeklyStart.clone().add(1, "week");
//     updateWeek(newStart);
//   });

//   // --- Initial Render on page load ---
//   const picker = $("#weekly-daterange input").data("daterangepicker");
//   picker.callback(initialDate);
// });