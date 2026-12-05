
// Display today's date
const todayDate = document.getElementById("todayDate");

todayDate.textContent = new Date().toLocaleDateString("en-IN", {
    day: "numeric",
    month: "long",
    year: "numeric"
});

// Add new assignment
const addTaskBtn = document.getElementById("addTaskBtn");
const taskList = document.getElementById("taskList");

addTaskBtn.addEventListener("click", function () {

    const taskName = prompt("Enter your assignment name:");

    if (taskName && taskName.trim() !== "") {

        const newTask = document.createElement("li");

        newTask.textContent = taskName.trim() + " - Pending";

        taskList.appendChild(newTask);

        alert("Assignment added successfully!");

    } else {
        alert("Please enter an assignment name.");
    }

});
