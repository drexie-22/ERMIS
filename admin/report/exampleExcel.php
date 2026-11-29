<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modify Excel File</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.3/xlsx.full.min.js"></script>
</head>
<body>
    <input type="file" id="upload-excel" accept=".xlsx, .xls" />
    <button id="save-excel">Save Modified Excel</button>

    <script>
        // Function to read the file
        document.getElementById('upload-excel').addEventListener('change', function(event) {
            const file = event.target.files[0];
            const reader = new FileReader();

            reader.onload = function(e) {
                const data = e.target.result;
                const wb = XLSX.read(data, { type: 'binary' });
                
                // You can now modify the workbook (wb)

                // Let's assume we're modifying the first sheet
                const ws = wb.Sheets[wb.SheetNames[0]];

                // Example: Modify the value of cell A1
                ws['A1'] = { v: 'Modified Content', t: 's' };

                // Save the modified file after making changes
                document.getElementById('save-excel').addEventListener('click', function() {
                    XLSX.writeFile(wb, 'modified_student_profile.xlsx');
                });
            };

            // Read the file as binary string
            reader.readAsBinaryString(file);
        });
    </script>
</body>
</html>
