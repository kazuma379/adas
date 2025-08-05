function sendQuery() {
    const queryText = document.getElementById("query-text").value.trim();
    const selectedConcern = document.getElementById("concerns").value;
    const fileUpload = document.getElementById("file-upload").files[0];

    if (queryText === '') {
        alert("Please enter a query before sending.");
        return;
    }

    const formData = new FormData();
    formData.append("queryText", queryText);
    formData.append("concern", selectedConcern);
    if (fileUpload) formData.append("fileUpload", fileUpload);

    fetch('submit_query.php', {
        method: 'POST',
        body: formData,
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            closeModal();
        } else {
            alert("Error: " + data.message);
        }
    })
    .catch(error => console.error("Error:", error));
}
