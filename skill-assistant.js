
document.addEventListener("DOMContentLoaded", async function () {

  // ==========================================
  // 1. PREVENT DUPLICATE CHATBOT
  // ==========================================

  if (document.getElementById("sb-chat-button")) return;


  // ==========================================
  // 2. LOAD STUDENT ASSESSMENT
  // ==========================================

  let assessment = {};

  function loadSessionAssessment() {
    try {
      return JSON.parse(
        sessionStorage.getItem("skillbridgeAssessment") || "{}"
      );
    } catch (error) {
      return {};
    }
  }

  try {
    const response = await fetch("backend/get_assessment.php", {
      method: "GET",
      credentials: "same-origin"
    });

    const result = await response.json();

    if (response.ok && result.success && result.assessment) {

      const db = result.assessment;

      assessment = {
        ...db,
        studentName:
          sessionStorage.getItem("skillbridgeUserName") || "Student",
        studyField: db.field || "",
        skills: Array.isArray(db.skills) ? db.skills : [],
        currentSkills: Array.isArray(db.skills) ? db.skills : [],
        careerGoal: db.goal || "",
        learningHours: db.pace || ""
      };

      sessionStorage.setItem(
        "skillbridgeAssessment",
        JSON.stringify(assessment)
      );

    } else {
      assessment = loadSessionAssessment();
    }

  } catch (error) {
    console.warn("Assessment loading error:", error);
    assessment = loadSessionAssessment();
  }


  // ==========================================
  // 3. BUILT-IN CAREER CATALOGUE
  // ==========================================

  const careerData = {

    "Programming": {
      career: "Software Developer",
      skills: [
        "Python",
        "JavaScript",
        "Problem Solving"
      ],
      plan: [
        "Learn programming fundamentals and basic syntax.",
        "Practise Python or JavaScript with simple exercises.",
        "Learn functions, loops, arrays and problem solving.",
        "Build small programming projects.",
        "Create a portfolio to showcase your work."
      ],
      resources: [
        ["freeCodeCamp", "https://www.freecodecamp.org/"],
        ["Python.org", "https://www.python.org/"],
        ["W3Schools", "https://www.w3schools.com/"]
      ]
    },

    "Web Development": {
      career: "Web Developer",
      skills: [
        "HTML",
        "CSS",
        "JavaScript"
      ],
      plan: [
        "Learn HTML structure and semantic elements.",
        "Practise CSS, layouts and responsive design.",
        "Learn JavaScript fundamentals.",
        "Build interactive web pages.",
        "Create a complete responsive website."
      ],
      resources: [
        ["W3Schools", "https://www.w3schools.com/"],
        ["MDN Web Docs", "https://developer.mozilla.org/"],
        ["freeCodeCamp", "https://www.freecodecamp.org/"]
      ]
    },

    "Design": {
      career: "UI/UX Designer",
      skills: [
        "Figma",
        "UI Design",
        "Creativity"
      ],
      plan: [
        "Understand design principles and visual hierarchy.",
        "Learn Figma basics.",
        "Study user experience and user research.",
        "Practise designing application screens.",
        "Build a UI/UX portfolio."
      ],
      resources: [
        ["Figma Learn", "https://help.figma.com/"],
        ["Canva Design School", "https://www.canva.com/designschool/"]
      ]
    },

    "Data Analysis": {
      career: "Data Analyst",
      skills: [
        "Python",
        "Excel",
        "Data Visualization"
      ],
      plan: [
        "Learn Excel fundamentals.",
        "Understand basic statistics.",
        "Learn Python for data analysis.",
        "Practise working with datasets.",
        "Create data analysis projects."
      ],
      resources: [
        ["Kaggle Learn", "https://www.kaggle.com/learn"],
        ["Microsoft Learn", "https://learn.microsoft.com/"]
      ]
    },

    "Cybersecurity": {
      career: "Cybersecurity Analyst",
      skills: [
        "Networking",
        "Linux",
        "Security Basics"
      ],
      plan: [
        "Understand computer networking fundamentals.",
        "Learn Linux basics.",
        "Study cybersecurity concepts.",
        "Explore defensive security practices.",
        "Complete beginner-friendly security learning labs."
      ],
      resources: [
        ["Cisco Skills for All", "https://skillsforall.com/"],
        ["Linux Journey", "https://linuxjourney.com/"]
      ]
    },

    "Business": {
      career: "Business Analyst",
      skills: [
        "Communication",
        "Excel",
        "Data Analysis"
      ],
      plan: [
        "Improve communication and analytical skills.",
        "Learn Excel fundamentals.",
        "Understand business processes.",
        "Practise analysing business problems.",
        "Create sample business analysis reports."
      ],
      resources: [
        ["Microsoft Learn", "https://learn.microsoft.com/"],
        ["Coursera", "https://www.coursera.org/"]
      ]
    }

  };


  // ==========================================
  // 4. LOAD ADMIN CAREERS AND RESOURCES
  // ==========================================

  try {

    const adminCareers = JSON.parse(
      localStorage.getItem("skillbridgeAdminCareers") || "null"
    );

    const adminResources = JSON.parse(
      localStorage.getItem("skillbridgeAdminResources") || "null"
    );

    if (Array.isArray(adminCareers)) {

      adminCareers.forEach(function (item) {

        if (!item || !item.interest || !item.name) return;

        const category = String(item.interest).trim();

        const categoryResources = Array.isArray(adminResources)
          ? adminResources.filter(resource => {

              if (!resource || !resource.url || !resource.category) {
                return false;
              }

              return (
                String(resource.category).trim().toLowerCase() ===
                  category.toLowerCase() &&
                /^https?:\/\//i.test(String(resource.url))
              );

            }).map(resource => [
              resource.name || resource.title || "Learning Resource",
              resource.url
            ])
          : [];

        const existingCategory = Object.keys(careerData).find(
          key => key.toLowerCase() === category.toLowerCase()
        );

        const matchingKey = existingCategory || category;

        careerData[matchingKey] = {

          career: item.name,

          skills: Array.isArray(item.skills)
            ? item.skills
            : [],

          plan: [
            "Understand the fundamentals of " + item.name + ".",
            "Practise the important skills related to this career.",
            "Complete a practical project.",
            "Build a portfolio to demonstrate your abilities."
          ],

          resources: categoryResources.length
            ? categoryResources
            : (careerData[matchingKey]?.resources || [])

        };

      });

    }

  } catch (error) {
    console.warn("Using built-in career catalogue.", error);
  }


  // ==========================================
  // 5. CHATBOT STYLING
  // ==========================================

  const style = document.createElement("style");

  style.textContent = `

    #sb-chat-button {
      position: fixed;
      bottom: 25px;
      right: 25px;
      z-index: 9999;
      border: none;
      border-radius: 50px;
      padding: 15px 22px;
      background: linear-gradient(135deg,#7157E8,#927CF5);
      color: white;
      font-weight: 700;
      cursor: pointer;
      box-shadow: 0 8px 25px #7157E855;
      transition: .2s;
    }

    #sb-chat-button:hover {
      transform: translateY(-3px);
    }

    #sb-chat-window {
      position: fixed;
      right: 25px;
      bottom: 90px;
      z-index: 9999;
      width: 370px;
      max-width: calc(100vw - 30px);
      height: 540px;
      max-height: calc(100vh - 120px);
      display: none;
      flex-direction: column;
      overflow: hidden;
      background: white;
      border: 1px solid #e9e2ff;
      border-radius: 22px;
      box-shadow: 0 15px 45px #26345b30;
      font-family: Arial, sans-serif;
    }

    #sb-chat-header {
      padding: 17px;
      color: white;
      background: linear-gradient(135deg,#7157E8,#8d76ed);
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    #sb-chat-header strong {
      font-size: 15px;
    }

    #sb-chat-header small {
      display: block;
      margin-top: 5px;
      font-size: 11px;
      opacity: .9;
    }

    #sb-chat-actions {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    #sb-chat-close,
    #sb-chat-clear {
      border: none;
      background: transparent;
      color: white;
      cursor: pointer;
      font-size: 20px;
      padding: 4px;
    }

    #sb-chat-messages {
      flex: 1;
      overflow-y: auto;
      padding: 15px;
      background: #fcfbff;
    }

    .sb-message {
      width: fit-content;
      max-width: 87%;
      padding: 11px 13px;
      margin-bottom: 12px;
      border-radius: 14px;
      font-size: 13px;
      line-height: 1.65;
      overflow-wrap: anywhere;
      white-space: pre-wrap;
    }

    .sb-bot {
      background: #f0ecff;
      color: #26345b;
      border-bottom-left-radius: 4px;
    }

    .sb-user {
      margin-left: auto;
      color: white;
      background: #7157E8;
      border-bottom-right-radius: 4px;
    }

    .sb-message a {
      display: inline-block;
      margin-top: 5px;
      color: #6248d1;
      font-weight: bold;
      text-decoration: underline;
    }

    #sb-chat-suggestions {
      display: flex;
      gap: 7px;
      overflow-x: auto;
      padding: 10px;
      background: white;
      border-top: 1px solid #eeeaff;
    }

    .sb-suggestion {
      flex-shrink: 0;
      padding: 8px 11px;
      border: 1px solid #ded6ff;
      border-radius: 20px;
      background: #faf9ff;
      color: #654bd0;
      font-size: 11px;
      cursor: pointer;
    }

    .sb-suggestion:hover {
      background: #eee9ff;
    }

    #sb-chat-form {
      display: flex;
      gap: 8px;
      padding: 12px;
      background: white;
      border-top: 1px solid #eeeaff;
    }

    #sb-chat-input {
      flex: 1;
      min-width: 0;
      padding: 12px;
      border: 1px solid #ddd7f5;
      border-radius: 12px;
      outline: none;
      font-size: 13px;
    }

    #sb-chat-input:focus {
      border-color: #7157E8;
    }

    #sb-chat-send {
      padding: 0 16px;
      border: none;
      border-radius: 12px;
      background: #7157E8;
      color: white;
      font-weight: bold;
      cursor: pointer;
    }

    #sb-chat-send:disabled {
      opacity: .6;
      cursor: not-allowed;
    }

    .sb-typing {
      color: #77718e;
      font-size: 12px;
      padding: 5px 10px 12px;
    }

    .sb-chat-footer {
      padding: 7px;
      text-align: center;
      background: white;
      color: #9891aa;
      font-size: 10px;
    }

    @media(max-width:450px) {

      #sb-chat-window {
        right: 10px;
        bottom: 80px;
        width: calc(100vw - 20px);
        max-width: none;
      }

      #sb-chat-button {
        right: 15px;
        bottom: 15px;
      }

    }

  `;

  document.head.appendChild(style);


  // ==========================================
  // 6. CREATE CHATBOT ELEMENTS
  // ==========================================

  const button = document.createElement("button");
  button.id = "sb-chat-button";
  button.textContent = "✦ Career Assistant";
  button.type = "button";
  button.setAttribute("aria-label", "Open Career Assistant");
  button.setAttribute("aria-expanded", "false");
  button.setAttribute("aria-controls", "sb-chat-window");

  const windowBox = document.createElement("div");
  windowBox.id = "sb-chat-window";
  windowBox.setAttribute("role", "dialog");
  windowBox.setAttribute("aria-label", "SkillBridge Career Assistant");

  const header = document.createElement("div");
  header.id = "sb-chat-header";

  const title = document.createElement("div");

  const heading = document.createElement("strong");
  heading.textContent = "✦ SkillBridge Assistant";

  const subtitle = document.createElement("small");
  subtitle.textContent = "Personal career guidance";

  title.append(heading, subtitle);

  const actions = document.createElement("div");
  actions.id = "sb-chat-actions";

  const clearButton = document.createElement("button");
  clearButton.id = "sb-chat-clear";
  clearButton.textContent = "↻";
  clearButton.title = "Clear chat";
  clearButton.type = "button";
  clearButton.setAttribute("aria-label", "Clear chat");

  const closeButton = document.createElement("button");
  closeButton.id = "sb-chat-close";
  closeButton.textContent = "×";
  closeButton.type = "button";
  closeButton.setAttribute("aria-label", "Close chatbot");

  actions.append(clearButton, closeButton);
  header.append(title, actions);

  const messages = document.createElement("div");
  messages.id = "sb-chat-messages";
  messages.setAttribute("aria-live", "polite");
  messages.setAttribute("aria-relevant", "additions");

  const suggestions = document.createElement("div");
  suggestions.id = "sb-chat-suggestions";

  const suggestionList = [
    "Suggest my career",
    "My skill gap",
    "Make my learning plan",
    "Free courses",
    "CV tips",
    "Interview tips"
  ];

  const form = document.createElement("form");
  form.id = "sb-chat-form";

  const input = document.createElement("input");
  input.id = "sb-chat-input";
  input.placeholder = "Ask about your career...";
  input.autocomplete = "off";
  input.required = true;
  input.maxLength = 300;
  input.setAttribute("aria-label", "Ask the career assistant");

  const sendButton = document.createElement("button");
  sendButton.id = "sb-chat-send";
  sendButton.textContent = "Send";
  sendButton.type = "submit";

  const footer = document.createElement("div");
  footer.className = "sb-chat-footer";
  footer.textContent = "Rule-based career guidance";

  suggestionList.forEach(function (question) {

    const suggestion = document.createElement("button");
    suggestion.className = "sb-suggestion";
    suggestion.type = "button";
    suggestion.textContent = question;

    suggestion.addEventListener("click", function () {
      sendMessage(question);
    });

    suggestions.appendChild(suggestion);

  });

  form.append(input, sendButton);

  windowBox.append(
    header,
    messages,
    suggestions,
    form,
    footer
  );

  document.body.append(button, windowBox);


  // ==========================================
  // 7. STUDENT INFORMATION HELPERS
  // ==========================================

  function getName() {
    return assessment.studentName ||
      assessment.name ||
      "Student";
  }

  function getInterests() {
    return Array.isArray(assessment.interests)
      ? assessment.interests
      : [];
  }

  function getSkills() {

    const skills =
      assessment.skills || assessment.currentSkills || [];

    if (!Array.isArray(skills)) return [];

    return skills.map(function (skill) {

      if (typeof skill === "string") {
        return skill;
      }

      if (skill && typeof skill === "object") {
        return skill.name || skill.skill_name || "";
      }

      return "";

    }).filter(Boolean);

  }

  function normalizeText(value) {
    return String(value || "")
      .toLowerCase()
      .trim()
      .replace(/[_-]/g, " ")
      .replace(/\s+/g, " ");
  }

  function normalizeSkill(skill) {

    const aliases = {
      "js": "javascript",
      "html5": "html",
      "css3": "css",
      "ui/ux": "ui ux",
      "problem solving": "problem solving"
    };

    const normalized = normalizeText(skill);

    return aliases[normalized] || normalized;

  }

  function getCareer() {

    for (const interest of getInterests()) {

      const matchingKey = Object.keys(careerData).find(
        key => normalizeText(key) === normalizeText(interest)
      );

      if (matchingKey) {
        return careerData[matchingKey];
      }

    }

    return null;

  }

  function getMissingSkills(career) {

    const studentSkills = getSkills().map(normalizeSkill);

    return career.skills.filter(function (skill) {
      return !studentSkills.includes(normalizeSkill(skill));
    });

  }


  // ==========================================
  // 8. DISPLAY MESSAGES
  // ==========================================

  function addMessage(message, type, links) {

    const bubble = document.createElement("div");
    bubble.className = "sb-message " + type;
    bubble.textContent = message;

    if (links && links.length) {

      links.forEach(function (link) {

        if (!Array.isArray(link) || !link[1]) return;

        let safeURL;

        try {
          safeURL = new URL(link[1], window.location.href);
        } catch (error) {
          return;
        }

        if (!["http:", "https:"].includes(safeURL.protocol)) {
          return;
        }

        bubble.appendChild(document.createElement("br"));

        const anchor = document.createElement("a");
        anchor.href = safeURL.href;
        anchor.textContent = "↗ " + String(link[0] || "Learning Resource");
        anchor.target = "_blank";
        anchor.rel = "noopener noreferrer";

        bubble.appendChild(anchor);

      });

    }

    messages.appendChild(bubble);
    messages.scrollTop = messages.scrollHeight;

  }

  function showTyping() {

    const typing = document.createElement("div");
    typing.className = "sb-typing";
    typing.id = "sb-typing";
    typing.textContent = "Assistant is preparing an answer...";

    messages.appendChild(typing);
    messages.scrollTop = messages.scrollHeight;

  }

  function removeTyping() {

    const typing = document.getElementById("sb-typing");

    if (typing) typing.remove();

  }


  // ==========================================
  // 9. RULE-BASED RESPONSE SYSTEM
  // ==========================================

  function getResponse(question) {

    const q = normalizeText(question);
    const career = getCareer();

    // Greeting

    if (
      /^(hello|hi|hey|good morning|good afternoon|good evening)\b/.test(q)
    ) {

      return {
        text: "Hello " + getName() +
          "! Welcome to SkillBridge. I can help you explore career options, improve your skills and create a learning plan."
      };

    }


    // Roadmap and learning plan

    if (
      q.includes("roadmap") ||
      q.includes("learning plan") ||
      q.includes("study plan") ||
      q.includes("steps") ||
      q.includes("plan")
    ) {

      if (career) {

        const pace = assessment.pace ||
          assessment.learningHours || "";

        return {
          text: "Here is your suggested learning roadmap for " +
            career.career + ":\n\n" +

            career.plan.map(function (step, index) {
              return (index + 1) + ". " + step;
            }).join("\n") +

            (pace
              ? "\n\nYour selected learning pace: " + pace +
                ". Follow your plan consistently."
              : "")
        };

      }

      return {
        text: "Here is a general career learning roadmap:\n\n1. Choose a career field.\n2. Learn its fundamentals.\n3. Practise important skills.\n4. Build practical projects.\n5. Create a portfolio.\n6. Prepare for job opportunities."
      };

    }


    // Skill gap

    if (
      q.includes("gap") ||
      q.includes("missing skill") ||
      q.includes("improve") ||
      q.includes("weak skill")
    ) {

      if (career) {

        const missing = getMissingSkills(career);

        return {
          text: missing.length
            ? "Your suggested career is " + career.career +
              ".\n\nSkills to focus on next:\n" +
              missing.map((skill, index) =>
                (index + 1) + ". " + skill
              ).join("\n") +
              "\n\nStart with one skill at a time and practise using small tasks."
            : "You have selected all the main skills listed for " +
              career.career +
              ". Now focus on practising them and building projects to demonstrate your knowledge."
        };

      }

      return {
        text: "Complete your assessment first. Then I can compare your current skills with the skills suggested for your career."
      };

    }


    // Learning resources

    if (
      q.includes("course") ||
      q.includes("resource") ||
      q.includes("free") ||
      q.includes("learn")
    ) {

      if (career) {

        return {
          text: "Here are some learning resources for " +
            career.career + ":",
          links: career.resources
        };

      }

      return {
        text: "You can explore these learning platforms:",
        links: [
          ["freeCodeCamp", "https://www.freecodecamp.org/"],
          ["W3Schools", "https://www.w3schools.com/"],
          ["Kaggle Learn", "https://www.kaggle.com/learn"],
          ["Microsoft Learn", "https://learn.microsoft.com/"]
        ]
      };

    }


    // Career recommendations

    if (
      q.includes("career") ||
      q.includes("recommend") ||
      q.includes("suitable") ||
      q.includes("profession") ||
      q.includes("job")
    ) {

      if (career) {

        return {
          text: "Hello " + getName() +
            "! Based on your assessment interests, your suggested career is " +
            career.career +
            ".\n\nThis suggestion is generated using our rule-based recommendation system. Explore the field and its skills before making your final career decision."
        };

      }

      return {
        text: "I need your assessment information to suggest a career. Please complete the assessment first."
      };

    }


    // CV guidance

    if (
      q.includes("cv") ||
      q.includes("resume")
    ) {

      return {
        text: "Here are some useful CV tips:\n\n1. Add your contact details.\n2. Mention your education.\n3. List relevant technical skills.\n4. Include academic and personal projects.\n5. Keep the layout clean and professional.\n6. Check spelling before sharing."
      };

    }


    // Interview guidance

    if (q.includes("interview")) {

      return {
        text: "Interview preparation tips:\n\n1. Learn about the role and organisation.\n2. Revise your basic concepts.\n3. Practise explaining your projects.\n4. Prepare examples of problem-solving.\n5. Speak clearly and honestly.\n6. Prepare a few questions about the role."
      };

    }


    // Portfolio and projects

    if (
      q.includes("portfolio") ||
      q.includes("project")
    ) {

      return {
        text: "Build a portfolio with 2–3 small projects.\n\nFor every project, explain:\n1. Project purpose.\n2. Technologies used.\n3. Main features.\n4. Your contribution.\n5. What you learned.\n\nAdd screenshots or a project link when available."
      };

    }


    // Programming guidance

    if (
      q.includes("programming") ||
      q.includes("python") ||
      q.includes("coding")
    ) {

      return {
        text: "Start with programming fundamentals:\n\n1. Variables and data types.\n2. Conditions.\n3. Loops.\n4. Functions.\n5. Lists and arrays.\n6. Basic problem solving.\n\nPractise simple exercises before moving to larger projects."
      };

    }


    // Web development guidance

    if (
      q.includes("web development") ||
      q.includes("website") ||
      q.includes("html") ||
      q.includes("css") ||
      q.includes("javascript")
    ) {

      return {
        text: "For web development, follow this learning order:\n\n1. HTML for webpage structure.\n2. CSS for styling and layouts.\n3. JavaScript for interaction.\n4. Responsive design.\n5. Build a complete website.\n\nYou can practise by creating a personal portfolio."
      };

    }


    // Education information

    if (
      q.includes("education") ||
      q.includes("qualification")
    ) {

      return {
        text: assessment.education
          ? "Your selected education level is " + assessment.education + "."
          : "Your education information is not available. Please complete your assessment."
      };

    }


    // Interests

    if (
      q.includes("interest") ||
      q.includes("my field")
    ) {

      return {
        text: getInterests().length
          ? "Your selected interests are: " + getInterests().join(", ") + "."
          : "Your assessment interests are not available yet. Please complete your assessment."
      };

    }


    // Thanks

    if (q.includes("thank")) {

      return {
        text: "You're welcome! Keep learning step by step. Every small project helps you develop your skills."
      };

    }


    // Default response

    return {
      text: "I'm here to help with:\n\n• Career recommendations\n• Skill gap analysis\n• Learning roadmaps\n• Free courses and resources\n• CV preparation\n• Interview tips\n• Projects and portfolios\n\nTry one of the suggested questions below!"
    };

  }


  // ==========================================
  // 10. SEND MESSAGE
  // ==========================================

  let isSending = false;

  function sendMessage(message) {

    const cleanMessage = String(message || "").trim();

    if (!cleanMessage || isSending) return;

    isSending = true;
    sendButton.disabled = true;

    addMessage(cleanMessage, "sb-user");

    input.value = "";

    showTyping();

    setTimeout(function () {

      removeTyping();

      const response = getResponse(cleanMessage);

      addMessage(
        response.text,
        "sb-bot",
        response.links
      );

      isSending = false;
      sendButton.disabled = false;

      input.focus();

    }, 500);

  }


  // ==========================================
  // 11. WELCOME MESSAGE
  // ==========================================

  function welcomeMessage() {

    let message =
      "Hi " + getName() +
      "! I'm your SkillBridge Career Assistant.\n\n";

    if (getCareer()) {

      message +=
        "I can help you explore your suggested career, identify skills to improve and plan your learning journey.";

    } else {

      message +=
        "I can help you explore career options, learn new skills and prepare for your future. Complete your assessment to receive personalized career guidance.";

    }

    addMessage(message, "sb-bot");

  }


  // ==========================================
  // 12. OPEN AND CLOSE CHATBOT
  // ==========================================

  button.addEventListener("click", function () {

    windowBox.style.display = "flex";
    button.style.display = "none";
    button.setAttribute("aria-expanded", "true");

    if (messages.children.length === 0) {
      welcomeMessage();
    }

    input.focus();

  });


  closeButton.addEventListener("click", function () {

    windowBox.style.display = "none";
    button.style.display = "block";
    button.setAttribute("aria-expanded", "false");
    button.focus();

  });


  // ==========================================
  // 13. CLEAR CHAT
  // ==========================================

  clearButton.addEventListener("click", function () {

    messages.replaceChildren();
    welcomeMessage();

  });


  // ==========================================
  // 14. FORM SUBMISSION
  // ==========================================

  form.addEventListener("submit", function (event) {

    event.preventDefault();

    sendMessage(input.value);

  });


  // ==========================================
  // 15. KEYBOARD ACCESSIBILITY
  // ==========================================

  document.addEventListener("keydown", function (event) {

    if (
      event.key === "Escape" &&
      windowBox.style.display === "flex"
    ) {

      windowBox.style.display = "none";
      button.style.display = "block";
      button.setAttribute("aria-expanded", "false");
      button.focus();

    }

  });

});
