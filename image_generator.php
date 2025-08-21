<!--api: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 taken from huggingface -- RafiJoy -->
<?php
session_start();
include 'db_connection.php';

// Check if user is logged in
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Image Generator</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: #ffe6f0; /* Light pinkish white */
            min-height: 100vh;
            color: #ff007a; /* Vibrant pink for text */
            overflow-x: hidden;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .navbar {
            background: pink; /* Pure white navbar */
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05); /* Subtle shadow to differentiate from body */
        }

        .navbar .logo {
            font-size: 1.5rem;
            font-weight: 700;
            color: #ff007a;
            text-transform: uppercase;
        }

        .navbar ul {
            list-style: none;
            display: flex;
            gap: 2rem;
        }

        .navbar ul li a {
            text-decoration: none;
            color: #ff007a;
            font-weight: 400;
            transition: color 0.3s ease, transform 0.3s ease, background 0.3s ease;
            padding: 0.5rem 1rem;
            border-radius: 5px;
        }

        .navbar ul li a:hover {
            color: #fff;
            transform: translateY(-3px);
            background: #ff007a;
        }

        .container {
            padding: 6rem 2rem 2rem;
            min-height: calc(100vh - 6rem);
            display: flex;
            justify-content: center;
        }

        .generator-card {
            background: #fff; /* White card */
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05); /* Subtle shadow to differentiate from body */
            width: 100%;
            max-width: 600px;
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .generator-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.1);
        }

        h1 {
            font-size: 2.5rem;
            margin-bottom: 1.5rem;
            color: #ff007a;
        }

        input[type="text"] {
            width: 100%;
            padding: 0.75rem;
            margin-bottom: 1rem;
            border: 2px solid #ff007a;
            border-radius: 25px;
            background: #fff;
            color: #ff007a;
            font-size: 1rem;
            outline: none;
            transition: border-color 0.3s ease;
        }

        input[type="text"]:focus {
            border-color: #e6006c; /* Slightly darker pink on focus */
        }

        button {
            padding: 0.75rem 1.5rem;
            margin-right: 1rem;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 700;
            transition: background 0.3s ease, transform 0.3s ease;
        }

        #generateBtn {
            background: #ff007a;
            color: #fff;
        }

        #generateBtn:hover {
            background: #e6006c;
            transform: translateY(-2px);
        }

        #downloadBtn {
            background: #ff007a;
            color: #fff;
            display: none;
        }

        #downloadBtn:hover {
            background: #e6006c;
            transform: translateY(-2px);
        }

        #outputImage {
            margin-top: 1.5rem;
            max-width: 100%;
            border-radius: 10px;
            transition: transform 0.3s ease;
        }

        #outputImage:hover {
            transform: scale(1.02);
        }

        #loading {
            display: none;
            margin-top: 1rem;
            color: #ff007a;
            font-style: italic;
        }

        @media (max-width: 768px) {
            .navbar ul {
                gap: 1rem;
            }
            .generator-card {
                padding: 1.5rem;
            }
            h1 {
                font-size: 2rem;
            }
            button {
                width: 100%;
                margin-bottom: 1rem;
            }
            #downloadBtn {
                margin-right: 0;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="logo">ImageGen</div>
        <ul>
            <li><a href="home.html">Home</a></li>
            <li><a href="admin_dashboard.php">Dashboard</a></li>
        </ul>
    </div>

    <div class="container">
        <div class="generator-card">
            <h1>Image Generator</h1>
            <input type="text" id="promptInput" placeholder="Enter your prompt (e.g., 'A futuristic city at night')">
            <button id="generateBtn" onclick="generateImage()">Generate Image</button>
            <button id="downloadBtn" onclick="downloadImage()">Download Image</button>
            <div id="loading">Generating...</div>
            <img id="outputImage" src="" alt="Generated Image">
        </div>
    </div>

    <script>
        const HUGGINGFACE_TOKEN = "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"; 
        const API_URL = "https://api-inference.huggingface.co/models/stabilityai/stable-diffusion-xl-base-1.0";

        async function generateImage() {
            const prompt = document.getElementById("promptInput").value;
            const outputImage = document.getElementById("outputImage");
            const loading = document.getElementById("loading");
            const downloadBtn = document.getElementById("downloadBtn");

            if (!prompt) {
                alert("Please enter a prompt!");
                return;
            }

            loading.style.display = "block";
            outputImage.src = "";
            downloadBtn.style.display = "none";

            try {
                const response = await fetch(API_URL, {
                    method: "POST",
                    headers: {
                        "Authorization": `Bearer ${HUGGINGFACE_TOKEN}`,
                        "Content-Type": "application/json",
                    },
                    body: JSON.stringify({
                        inputs: prompt,
                        options: { wait_for_model: true },
                    }),
                });

                if (!response.ok) {
                    const errorText = await response.text();
                    console.log("Response status:", response.status);
                    console.log("Error details:", errorText);
                    throw new Error(`HTTP error! Status: ${response.status}, Details: ${errorText}`);
                }

                const blob = await response.blob();
                const imageUrl = URL.createObjectURL(blob);
                outputImage.src = imageUrl;
                downloadBtn.style.display = "inline-block";
                downloadBtn.dataset.imageUrl = imageUrl;
            } catch (error) {
                console.error("Error details:", error);
                alert("Error: " + error.message);
            } finally {
                loading.style.display = "none";
            }
        }

        function downloadImage() {
            const downloadBtn = document.getElementById("downloadBtn");
            const imageUrl = downloadBtn.dataset.imageUrl;
            if (imageUrl) {
                const link = document.createElement("a");
                link.href = imageUrl;
                link.download = `generated_image_${new Date().getTime()}.png`;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            }
        }
    </script>
</body>
</html>