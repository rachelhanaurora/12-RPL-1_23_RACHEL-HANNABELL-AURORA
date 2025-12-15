        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
        }

        $(document).ready(function() {
            $('.alert').delay(5000).fadeOut();
        });

        function validateForm(formId) {
            const form = document.getElementById(formId);
            const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
            let isValid = true;

            inputs.forEach(input => {
                if (!input.value.trim()) {
                    input.style.borderColor = '#dc3545';
                    isValid = false;
                } else {
                    input.style.borderColor = '#e0e0e0';
                }
            });

            return isValid;
        }

        function getStatusBadgeClass(status) {
            switch(status) {
                case 'Menunggu Approval':
                    return 'status-waiting';
                case 'Approved':
                    return 'status-approved';
                case 'On Progress':
                    return 'status-progress';
                case 'Done':
                    return 'status-done';
                default:
                    return 'status-waiting';
            }
        }

        function confirmAction(message, url) {
            if (confirm(message)) {
                window.location.href = url;
            }
        }
    </script>
</body>
</html>