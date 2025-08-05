function showQueries() {
    document.getElementById('announcement-section').style.display = 'none';
    document.getElementById('queries-section').style.display = 'block';
    document.getElementById('faqs-section').style.display = 'none';
    document.getElementById('user-info-section').style.display = 'none';
    document.querySelector('.plus-button').style.display = 'block';

    fetch('get_queries.php')
        .then(response => response.json())
        .then(data => {
            const queriesSection = document.getElementById('queries-section');
            queriesSection.innerHTML = '<h2>Queries</h2>';
            if (data.length === 0) {
                queriesSection.innerHTML += '<p>No queries submitted yet.</p>';
            } else {
                data.forEach(query => {
                    queriesSection.innerHTML += `
                        <div class="query">
                            <p><strong>Concern:</strong> ${query.concern}</p>
                            <p><strong>Message:</strong> ${query.query_text}</p>
                            ${query.file_path ? `<p><a href="${query.file_path}" target="_blank">View File</a></p>` : ''}
                        </div>`;
                });
            }
        })
        .catch(error => console.error('Error fetching queries:', error));
}
