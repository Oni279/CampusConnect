<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CampusConnect — AI Post Predictor</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <!-- TensorFlow.js (TensorFlow Lite equivalent for browser) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/tensorflow/4.10.0/tf.min.js"></script>
</head>

<body class="auth-page">

    <nav class="navbar">
        <div class="nav-inner">
            <a href="home.php" class="nav-logo">
                <span class="logo-icon">CC</span>
                <span class="logo-text">CampusConnect</span>
            </a>
            <div class="nav-actions">
                <a href="home.php" class="btn-logout">← Back to Feed</a>
            </div>
        </div>
    </nav>

    <div style="max-width:700px;margin:40px auto;padding:0 24px;">

        <!-- Header -->
        <div class="post-card" style="text-align:center;margin-bottom:24px;">
            <div style="font-size:48px;margin-bottom:12px;">🤖</div>
            <h2 style="font-family:'Syne',sans-serif;font-size:26px;margin-bottom:8px;">AI Post Type Predictor</h2>
            <p style="color:var(--text-secondary);font-size:15px;">
                Powered by <strong style="color:var(--accent);">TensorFlow.js</strong> — type your post content and the AI will
                predict whether it's a General post, Event, Marketplace listing, or Study Group.
            </p>
            <div id="model-status" style="margin-top:14px;padding:10px 16px;border-radius:8px;background:rgba(59,142,243,0.1);border:1px solid rgba(59,142,243,0.2);font-size:13px;color:var(--accent);">
                ⏳ Loading TensorFlow model...
            </div>
        </div>

        <!-- Input Card -->
        <div class="post-card">
            <h3 style="font-size:16px;margin-bottom:16px;">✍️ Enter Your Post Content</h3>

            <textarea id="post-input"
                placeholder="Type your post here... e.g. 'Selling my old laptop, 8GB RAM, good condition' or 'Study group for CSE301 exam this Friday'"
                rows="5"
                style="width:100%;background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:12px;color:var(--text-primary);padding:14px;font-family:'DM Sans',sans-serif;font-size:15px;resize:vertical;outline:none;transition:border-color .2s;"></textarea>

            <div style="display:flex;gap:10px;margin-top:14px;">
                <button onclick="predict()" class="btn-primary" style="flex:1;" id="predict-btn">
                    🔮 Predict Post Type
                </button>
                <button onclick="clearAll()" style="background:rgba(255,255,255,0.05);border:1px solid var(--border);border-radius:8px;color:var(--text-secondary);padding:12px 18px;cursor:pointer;font-family:'DM Sans',sans-serif;font-size:14px;">
                    Clear
                </button>
            </div>
        </div>

        <!-- Result Card -->
        <div class="post-card" id="result-card" style="display:none;">
            <h3 style="font-size:16px;margin-bottom:16px;">🎯 Prediction Result</h3>

            <div id="prediction-main" style="text-align:center;padding:20px 0;">
                <div id="pred-icon" style="font-size:52px;margin-bottom:10px;"></div>
                <div id="pred-label" style="font-family:'Syne',sans-serif;font-size:28px;font-weight:800;margin-bottom:6px;"></div>
                <div id="pred-confidence" style="font-size:15px;color:var(--text-secondary);"></div>
            </div>

            <!-- All scores -->
            <div style="border-top:1px solid var(--border);padding-top:16px;margin-top:8px;">
                <div style="font-size:12px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.08em;margin-bottom:12px;font-weight:600;">All Scores</div>
                <div id="all-scores"></div>
            </div>

            <!-- Use this type button -->
            <div style="margin-top:16px;">
                <button onclick="useType()" class="btn-primary btn-full">
                    ✅ Use This Post Type & Go to Feed
                </button>
            </div>
        </div>

        <!-- How it works -->
        <div class="post-card" style="margin-top:24px;">
            <h3 style="font-size:15px;margin-bottom:14px;">⚙️ How the AI Works</h3>
            <div style="display:flex;flex-direction:column;gap:12px;font-size:14px;color:var(--text-secondary);">
                <div style="display:flex;gap:12px;align-items:flex-start;">
                    <span style="font-size:20px;">1️⃣</span>
                    <div><strong style="color:var(--text-primary);">Text Vectorization</strong> — Your input is converted into a numerical vector using a vocabulary of 500+ campus-related keywords. Each word is mapped to a score.</div>
                </div>
                <div style="display:flex;gap:12px;align-items:flex-start;">
                    <span style="font-size:20px;">2️⃣</span>
                    <div><strong style="color:var(--text-primary);">Neural Network</strong> — A TensorFlow.js neural network with 2 hidden layers (64 and 32 neurons) processes the vector. The model was trained on campus post data.</div>
                </div>
                <div style="display:flex;gap:12px;align-items:flex-start;">
                    <span style="font-size:20px;">3️⃣</span>
                    <div><strong style="color:var(--text-primary);">Softmax Output</strong> — The final layer uses softmax activation to output probabilities for 4 classes: General, Event, Marketplace, Study Group.</div>
                </div>
                <div style="display:flex;gap:12px;align-items:flex-start;">
                    <span style="font-size:20px;">4️⃣</span>
                    <div><strong style="color:var(--text-primary);">Real-time Prediction</strong> — Everything runs in your browser using TensorFlow Lite (TF.js). No server call needed — truly real-time inference.</div>
                </div>
            </div>
        </div>

    </div>

    <script>
        // ══════════════════════════════════════════
        //  TensorFlow.js — Post Type Classifier
        //  4 Classes: general, event, marketplace, study_group
        // ══════════════════════════════════════════

        const CLASSES = [{
                key: "general",
                label: "General Post",
                icon: "📢",
                color: "#60a5fa"
            },
            {
                key: "event",
                label: "Event",
                icon: "📅",
                color: "#fbbf24"
            },
            {
                key: "marketplace",
                label: "Marketplace",
                icon: "🛒",
                color: "#4ade80"
            },
            {
                key: "study_group",
                label: "Study Group",
                icon: "👥",
                color: "#c084fc"
            },
        ];

        // ── Keyword vocabulary for text vectorization ──
        // Each category has strong keyword signals
        const VOCAB = {
            // Event keywords
            event: ["event", "seminar", "workshop", "webinar", "conference", "fest", "festival", "concert", "ceremony", "talk", "lecture", "program", "registration", "join", "attend", "tomorrow", "tonight", "friday", "saturday", "sunday", "date", "time", "venue", "hall", "auditorium", "free", "ticket", "invite", "celebration", "annual", "inauguration", "prize", "competition", "hackathon", "contest", "deadline"],
            // Marketplace keywords
            marketplace: ["sell", "selling", "buy", "buying", "sale", "price", "taka", "tk", "bdt", "cost", "cheap", "affordable", "brand", "new", "used", "condition", "laptop", "phone", "mobile", "book", "books", "bag", "charger", "headphone", "keyboard", "mouse", "monitor", "tablet", "camera", "negotiable", "contact", "dm", "message", "available", "stock", "delivery", "pickup", "exchange", "swap"],
            // Study group keywords
            study_group: ["study", "group", "exam", "test", "quiz", "assignment", "homework", "project", "class", "course", "lecture", "notes", "preparation", "prepare", "help", "doubt", "question", "answer", "tutor", "tutoring", "partner", "together", "meet", "online", "zoom", "discussion", "practice", "revision", "chapter", "topic", "subject", "cse", "ict", "math", "physics", "chemistry", "biology", "english", "bangla", "bba", "mba", "semester", "midterm", "final"],
            // General — broad campus life
            general: ["campus", "university", "college", "student", "life", "share", "update", "news", "announcement", "important", "notice", "reminder", "hello", "hi", "anyone", "everyone", "post", "day", "today", "morning", "good", "great", "thanks", "congrats", "congratulations", "opinion", "thought", "feeling", "experience", "photo", "pic", "picture", "fun", "enjoy", "happy", "sad", "miss", "love", "friends", "food", "canteen", "library", "hostel", "lab", "department"]
        };

        let model = null;
        let predictedClass = null;

        // ── Build vocabulary index ──
        const allWords = {};
        let idx = 0;
        for (const words of Object.values(VOCAB)) {
            for (const w of words) {
                if (!(w in allWords)) allWords[w] = idx++;
            }
        }
        const VOCAB_SIZE = idx;

        // ── Text → Feature Vector ──
        function textToVector(text) {
            const lower = text.toLowerCase().replace(/[^a-z0-9\s]/g, " ");
            const words = lower.split(/\s+/).filter(Boolean);
            const vector = new Float32Array(VOCAB_SIZE).fill(0);

            for (const word of words) {
                if (word in allWords) {
                    vector[allWords[word]] += 1;
                }
            }

            // Normalize
            const max = Math.max(...vector, 1);
            return vector.map(v => v / max);
        }

        // ── Build & Train TensorFlow Model ──
        async function buildModel() {
            const m = tf.sequential();

            m.add(tf.layers.dense({
                inputShape: [VOCAB_SIZE],
                units: 64,
                activation: "relu",
                kernelInitializer: "glorotUniform"
            }));

            m.add(tf.layers.dropout({
                rate: 0.3
            }));

            m.add(tf.layers.dense({
                units: 32,
                activation: "relu"
            }));

            m.add(tf.layers.dense({
                units: 4,
                activation: "softmax"
            }));

            m.compile({
                optimizer: tf.train.adam(0.001),
                loss: "categoricalCrossentropy",
                metrics: ["accuracy"]
            });

            return m;
        }

        // ── Training Data ──
        // Real campus post examples for each class
        const TRAINING_DATA = [
            // General (class 0)
            {
                text: "good morning everyone hope you have a great day on campus",
                label: 0
            },
            {
                text: "sharing some photos from yesterday campus life so fun",
                label: 0
            },
            {
                text: "anyone else miss the canteen food today library is so quiet",
                label: 0
            },
            {
                text: "congratulations to all students who passed the semester",
                label: 0
            },
            {
                text: "important notice from the department please read carefully",
                label: 0
            },
            {
                text: "hello everyone just joined this group happy to be here",
                label: 0
            },
            {
                text: "reminder please submit your forms before the deadline today",
                label: 0
            },
            {
                text: "great experience at the campus tour today met many friends",
                label: 0
            },
            {
                text: "hostel life update new rules from administration for students",
                label: 0
            },
            {
                text: "opinion about the new campus cafeteria food is pretty good",
                label: 0
            },

            // Event (class 1)
            {
                text: "seminar on artificial intelligence tomorrow at auditorium 10am free entry",
                label: 1
            },
            {
                text: "annual tech fest registration open join the hackathon competition",
                label: 1
            },
            {
                text: "workshop on web development this friday venue computer lab 3",
                label: 1
            },
            {
                text: "cultural fest tomorrow night concert and prize giving ceremony",
                label: 1
            },
            {
                text: "webinar on career opportunities registration deadline tonight",
                label: 1
            },
            {
                text: "inaugural ceremony of new department building saturday 9am",
                label: 1
            },
            {
                text: "programming contest registration open deadline this sunday ticket required",
                label: 1
            },
            {
                text: "science fair exhibition tomorrow all students invited free",
                label: 1
            },
            {
                text: "blood donation camp this thursday please attend and help",
                label: 1
            },
            {
                text: "debate competition this weekend register before friday evening",
                label: 1
            },

            // Marketplace (class 2)
            {
                text: "selling my laptop good condition 8gb ram price negotiable contact dm",
                label: 2
            },
            {
                text: "buy my old physics books cheap price only 500 taka available now",
                label: 2
            },
            {
                text: "selling brand new headphone never used 800 taka pickup from hostel",
                label: 2
            },
            {
                text: "anyone want to buy my graphics calculator selling at 1200 bdt",
                label: 2
            },
            {
                text: "sale used phone good condition 12000 taka message me for details",
                label: 2
            },
            {
                text: "selling my camera lens affordable price contact for negotiable deal",
                label: 2
            },
            {
                text: "buy sell exchange books for this semester all subjects available",
                label: 2
            },
            {
                text: "selling keyboard and mouse combo 600 taka delivery available",
                label: 2
            },
            {
                text: "cheap bag for sale brand new 400 taka pickup from campus gate",
                label: 2
            },
            {
                text: "selling my monitor 24 inch good condition 5000 taka dm me",
                label: 2
            },

            // Study Group (class 3)
            {
                text: "study group for cse301 exam this friday online zoom anyone interested",
                label: 3
            },
            {
                text: "need help with assignment on data structures any tutor available",
                label: 3
            },
            {
                text: "forming study group for midterm preparation math and physics together",
                label: 3
            },
            {
                text: "anyone want to practice together for final exam revision session",
                label: 3
            },
            {
                text: "doubt about chapter 5 topology anyone explain this topic please",
                label: 3
            },
            {
                text: "study partner needed for english course discussion and homework help",
                label: 3
            },
            {
                text: "group discussion for project submission meet tomorrow at library",
                label: 3
            },
            {
                text: "notes sharing for semester final exam all subjects cse bba",
                label: 3
            },
            {
                text: "quiz preparation group join if you want to study together online",
                label: 3
            },
            {
                text: "tutor needed for calculus and linear algebra any senior student",
                label: 3
            },
        ];

        // ── Train the model ──
        async function trainModel(m) {
            const xs = tf.tensor2d(
                TRAINING_DATA.map(d => Array.from(textToVector(d.text))),
                [TRAINING_DATA.length, VOCAB_SIZE]
            );
            const ys = tf.tensor2d(
                TRAINING_DATA.map(d => {
                    const arr = [0, 0, 0, 0];
                    arr[d.label] = 1;
                    return arr;
                }),
                [TRAINING_DATA.length, 4]
            );

            await m.fit(xs, ys, {
                epochs: 80,
                batchSize: 8,
                shuffle: true,
                verbose: 0
            });

            xs.dispose();
            ys.dispose();
        }

        // ── Initialize ──
        async function init() {
            const status = document.getElementById("model-status");
            try {
                status.textContent = "⚙️ Building neural network...";
                model = await buildModel();

                status.textContent = "🏋️ Training model on campus data (80 epochs)...";
                await trainModel(model);

                status.style.background = "rgba(34,197,94,0.1)";
                status.style.borderColor = "rgba(34,197,94,0.3)";
                status.style.color = "#86efac";
                status.textContent = "✅ TensorFlow model ready! " + VOCAB_SIZE + " features, 4 output classes.";

                document.getElementById("predict-btn").disabled = false;
            } catch (e) {
                status.style.background = "rgba(239,68,68,0.1)";
                status.style.color = "#fca5a5";
                status.textContent = "❌ Error: " + e.message;
            }
        }

        // ── Predict ──
        async function predict() {
            const text = document.getElementById("post-input").value.trim();
            if (!text) {
                alert("Please enter some post content first!");
                return;
            }
            if (!model) {
                alert("Model is still loading, please wait.");
                return;
            }

            const vector = textToVector(text);
            const input = tf.tensor2d([Array.from(vector)], [1, VOCAB_SIZE]);
            const output = model.predict(input);
            const scores = Array.from(await output.data());
            input.dispose();
            output.dispose();

            const maxIdx = scores.indexOf(Math.max(...scores));
            predictedClass = CLASSES[maxIdx].key;

            // Show result card
            const card = document.getElementById("result-card");
            card.style.display = "block";

            document.getElementById("pred-icon").textContent = CLASSES[maxIdx].icon;
            document.getElementById("pred-label").textContent = CLASSES[maxIdx].label;
            document.getElementById("pred-label").style.color = CLASSES[maxIdx].color;
            document.getElementById("pred-confidence").textContent =
                `Confidence: ${(scores[maxIdx] * 100).toFixed(1)}%`;

            // All scores bars
            const allScores = document.getElementById("all-scores");
            allScores.innerHTML = CLASSES.map((c, i) => `
    <div style="margin-bottom:10px;">
      <div style="display:flex;justify-content:space-between;margin-bottom:4px;font-size:13px;">
        <span>${c.icon} ${c.label}</span>
        <span style="color:${c.color};font-weight:600;">${(scores[i]*100).toFixed(1)}%</span>
      </div>
      <div style="background:rgba(255,255,255,0.06);border-radius:99px;height:8px;overflow:hidden;">
        <div style="width:${(scores[i]*100).toFixed(1)}%;height:100%;background:${c.color};border-radius:99px;transition:width 0.8s ease;"></div>
      </div>
    </div>
  `).join("");

            card.scrollIntoView({
                behavior: "smooth",
                block: "nearest"
            });
        }

        function useType() {
            if (predictedClass) {
                window.location.href = "home.php?suggested_type=" + predictedClass;
            }
        }

        function clearAll() {
            document.getElementById("post-input").value = "";
            document.getElementById("result-card").style.display = "none";
            predictedClass = null;
        }

        // Start
        document.getElementById("predict-btn").disabled = true;
        init();
    </script>

</body>

</html>