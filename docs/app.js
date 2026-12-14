(function () {
  "use strict";

  const STORAGE_KEY = "unreconnect-static-demo-v1";
  const PAGE_TITLES = {
    dashboard: "Dashboard",
    events: "Events",
    jobs: "Career opportunities",
    forum: "Community forum",
    directory: "Alumni directory",
    gallery: "Community gallery",
    profile: "My profile",
    about: "About this demo"
  };

  const events = [
    {
      id: "networking-evening",
      title: "Alumni networking evening",
      category: "Networking",
      date: "2027-01-22T17:30:00",
      place: "UNRE Campus · Main Hall",
      attendees: 48,
      description: "Reconnect with classmates, meet new graduates, and share what you have learned along the way."
    },
    {
      id: "career-conversations",
      title: "Career conversations: building your next step",
      category: "Professional development",
      date: "2027-02-06T10:00:00",
      place: "Online · Community session",
      attendees: 31,
      description: "A practical conversation about career growth, mentoring, and making the most of your alumni network."
    },
    {
      id: "community-day",
      title: "Community impact day",
      category: "Volunteering",
      date: "2027-02-20T08:30:00",
      place: "Lae · University grounds",
      attendees: 24,
      description: "Join fellow alumni for a day of service, collaboration, and community connection."
    },
    {
      id: "graduate-welcome",
      title: "Welcome new graduates",
      category: "Community",
      date: "2027-03-12T16:00:00",
      place: "UNRE Campus · Student Centre",
      attendees: 62,
      description: "Help recent graduates feel at home in the alumni community and share a few lessons from your journey."
    }
  ];

  const jobs = [
    {
      id: "systems-support",
      title: "IT Support Officer",
      company: "Pacific Digital Services",
      location: "Port Moresby",
      type: "Full-time",
      posted: "Posted recently",
      description: "Support staff and customers with day-to-day technology, account access, and service requests."
    },
    {
      id: "project-coordinator",
      title: "Community Project Coordinator",
      company: "Highlands Development Group",
      location: "Lae · Hybrid",
      type: "Full-time",
      posted: "Posted this week",
      description: "Coordinate community programmes, maintain partner relationships, and report on project progress."
    },
    {
      id: "junior-analyst",
      title: "Junior Data Analyst",
      company: "Green Future PNG",
      location: "Flexible",
      type: "Early career",
      posted: "Posted this week",
      description: "Help turn programme and field data into clear, useful insights for teams and community partners."
    },
    {
      id: "finance-assistant",
      title: "Finance and Administration Assistant",
      company: "Melanesian Enterprise Network",
      location: "Goroka",
      type: "Full-time",
      posted: "Posted recently",
      description: "Provide reliable administrative support, organize records, and assist with finance processes."
    }
  ];

  const alumni = [
    { name: "Jordan Mako", initials: "JM", programme: "Environmental Science", year: "2022", location: "Lae", role: "Project Officer" },
    { name: "Lina Kora", initials: "LK", programme: "Agriculture", year: "2020", location: "Goroka", role: "Agricultural Advisor" },
    { name: "Tomas Wari", initials: "TW", programme: "Information Technology", year: "2023", location: "Port Moresby", role: "Systems Analyst" },
    { name: "Mere Namba", initials: "MN", programme: "Forestry", year: "2019", location: "Madang", role: "Field Coordinator" },
    { name: "David Sengi", initials: "DS", programme: "Natural Resource Management", year: "2021", location: "Lae", role: "Community Liaison" },
    { name: "Ruth Aisi", initials: "RA", programme: "Fisheries", year: "2024", location: "Kavieng", role: "Research Assistant" }
  ];

  const galleryItems = [
    { title: "Learning and growing together", detail: "Campus life · Sample image", symbol: "✦" },
    { title: "Building stronger communities", detail: "Community · Sample image", symbol: "◇" },
    { title: "Celebrating new graduates", detail: "Graduation · Sample image", symbol: "✧" },
    { title: "Ideas that make a difference", detail: "Research · Sample image", symbol: "⌘" },
    { title: "A network across Papua New Guinea", detail: "Alumni · Sample image", symbol: "⌖" },
    { title: "The next generation of leaders", detail: "Future · Sample image", symbol: "❋" }
  ];

  const pageView = document.getElementById("page-view");
  const pageContent = document.getElementById("page-content");
  const sectionLabel = document.getElementById("current-section");
  const storageNotice = document.getElementById("storage-notice");
  const toastRegion = document.getElementById("toast-region");
  const sidebar = document.getElementById("sidebar");
  const menuToggle = document.getElementById("menu-toggle");
  const sidebarBackdrop = document.getElementById("sidebar-backdrop");

  function seedState() {
    return {
      profile: {
        name: "Jordan Mako",
        programme: "Environmental Science",
        graduationYear: "2022",
        location: "Lae, Papua New Guinea",
        role: "Project Officer",
        email: "jordan.mako@example.com",
        bio: "I enjoy working with communities and partners to build practical, sustainable projects."
      },
      rsvps: [],
      applications: [],
      posts: [
        {
          id: "welcome-network",
          title: "Welcome to the alumni community",
          category: "Introductions",
          body: "Use this space to reconnect, ask a question, or share an opportunity with fellow graduates.",
          author: "UNREConnect team",
          date: "Community welcome"
        },
        {
          id: "career-advice",
          title: "What helped you take your first career step?",
          category: "Career advice",
          body: "Share a practical tip, a helpful contact, or an experience that made a difference when you were starting out.",
          author: "Lina Kora",
          date: "Posted recently"
        }
      ]
    };
  }

  function loadState() {
    const defaults = seedState();
    try {
      const saved = window.localStorage.getItem(STORAGE_KEY);
      if (!saved) return defaults;

      const parsed = JSON.parse(saved);
      if (!parsed || typeof parsed !== "object" || Array.isArray(parsed)) {
        throw new Error("Saved demo data has an unexpected format.");
      }

      return {
        profile: { ...defaults.profile, ...(parsed.profile && typeof parsed.profile === "object" ? parsed.profile : {}) },
        rsvps: Array.isArray(parsed.rsvps) ? parsed.rsvps.filter((id) => typeof id === "string") : [],
        applications: Array.isArray(parsed.applications) ? parsed.applications.filter((id) => typeof id === "string") : [],
        posts: Array.isArray(parsed.posts) ? parsed.posts.filter((post) => post && typeof post === "object") : defaults.posts
      };
    } catch (error) {
      showStorageNotice("Saved demo information could not be read. The demo is using fresh sample data in this tab.");
      return defaults;
    }
  }

  let state = loadState();
  let activePage = validPage(window.location.hash.slice(1)) || "dashboard";

  function validPage(value) {
    return Object.prototype.hasOwnProperty.call(PAGE_TITLES, value) ? value : null;
  }

  function escapeHtml(value) {
    return String(value == null ? "" : value).replace(/[&<>"']/g, function (character) {
      return {
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#39;"
      }[character];
    });
  }

  function showStorageNotice(message) {
    storageNotice.textContent = message;
    storageNotice.hidden = false;
  }

  function saveState() {
    try {
      window.localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
    } catch (error) {
      showStorageNotice("Your changes are active in this tab but could not be saved in this browser.");
    }
  }

  function notify(message) {
    const toast = document.createElement("div");
    toast.className = "toast";
    toast.textContent = message;
    toastRegion.appendChild(toast);
    window.setTimeout(function () {
      toast.remove();
    }, 3500);
  }

  function formatDate(value, options) {
    return new Date(value).toLocaleDateString(undefined, options || { month: "short", day: "numeric", year: "numeric" });
  }

  function getInitials(name) {
    return String(name || "")
      .trim()
      .split(/\s+/)
      .slice(0, 2)
      .map((part) => part.charAt(0).toUpperCase())
      .join("") || "AL";
  }

  function pageHeading(eyebrow, title, description, action) {
    return `<header class="page-heading"><div><p class="eyebrow">${escapeHtml(eyebrow)}</p><h1>${escapeHtml(title)}</h1><p>${escapeHtml(description)}</p></div>${action || ""}</header>`;
  }

  function panelHeader(title, subtitle, page) {
    return `<div class="panel-header"><div><h2>${escapeHtml(title)}</h2><p>${escapeHtml(subtitle)}</p></div><button class="text-link" type="button" data-page="${escapeHtml(page)}">View all <span aria-hidden="true">→</span></button></div>`;
  }

  function statCard(label, value, icon, tone) {
    return `<article class="stat-card"><span class="stat-icon ${tone}" aria-hidden="true">${icon}</span><span class="stat-copy"><span>${escapeHtml(label)}</span><strong>${escapeHtml(value)}</strong></span></article>`;
  }

  function eventRow(event) {
    const attending = state.rsvps.includes(event.id);
    return `<article class="feed-item">
      <span class="event-date"><strong>${escapeHtml(formatDate(event.date, { day: "2-digit" }))}</strong><span>${escapeHtml(formatDate(event.date, { month: "short" }))}</span></span>
      <span class="feed-copy"><strong>${escapeHtml(event.title)}</strong><span>${escapeHtml(event.place)}</span><small>${escapeHtml(formatDate(event.date, { weekday: "short", hour: "numeric", minute: "2-digit" }))} · ${event.attendees + (attending ? 1 : 0)} attending</small></span>
      <button class="button-secondary small ${attending ? "is-done" : ""}" type="button" data-rsvp="${escapeHtml(event.id)}" aria-pressed="${attending}">${attending ? "Going" : "RSVP"}</button>
    </article>`;
  }

  function jobRow(job) {
    const applied = state.applications.includes(job.id);
    return `<article class="job-row"><span class="job-company" aria-hidden="true">${escapeHtml(getInitials(job.company))}</span><span class="feed-copy"><strong>${escapeHtml(job.title)}</strong><span>${escapeHtml(job.company)} · ${escapeHtml(job.location)}</span></span><button class="button-secondary small ${applied ? "is-done" : ""}" type="button" data-apply="${escapeHtml(job.id)}" aria-pressed="${applied}">${applied ? "Saved" : "Save"}</button></article>`;
  }

  function dashboardPage() {
    const firstName = state.profile.name.trim().split(/\s+/)[0] || "Alumni";
    const eventRows = events.slice(0, 3).map(eventRow).join("");
    const jobRows = jobs.slice(0, 3).map(jobRow).join("");
    return `<section class="welcome-panel">
      <div><p class="eyebrow">YOUR ALUMNI COMMUNITY</p><h1>Welcome back, ${escapeHtml(firstName)}</h1><p>Reconnect with your community, discover opportunities, and keep growing together.</p></div>
      <span class="welcome-date">${escapeHtml(new Date().toLocaleDateString(undefined, { weekday: "long", month: "long", day: "numeric", year: "numeric" }))}</span>
    </section>
    <section class="stats-grid" aria-label="Community overview">
      ${statCard("Upcoming events", String(events.length), "▦", "")}
      ${statCard("Career opportunities", String(jobs.length), "▣", "green")}
      ${statCard("Community discussions", String(state.posts.length), "◌", "blue")}
    </section>
    <div class="content-grid">
      <section class="panel">${panelHeader("Upcoming events", "Meet, learn, and reconnect with the community", "events")}<div class="feed-list">${eventRows}</div></section>
      <section class="panel">${panelHeader("Career opportunities", "Roles shared with the alumni network", "jobs")}<div class="feed-list">${jobRows}</div></section>
    </div>`;
  }

  function eventsPage() {
    const cards = events.map(function (event) {
      const attending = state.rsvps.includes(event.id);
      return `<article class="event-card">
        <div class="event-card-top"><span class="category-tag gold">${escapeHtml(event.category)}</span><span class="count-pill">${event.attendees + (attending ? 1 : 0)} attending</span></div>
        <h3>${escapeHtml(event.title)}</h3><p>${escapeHtml(event.description)}</p>
        <div class="card-meta"><span>▦ ${escapeHtml(formatDate(event.date, { weekday: "short", month: "short", day: "numeric" }))}</span><span>◷ ${escapeHtml(formatDate(event.date, { hour: "numeric", minute: "2-digit" }))}</span><span>⌖ ${escapeHtml(event.place)}</span></div>
        <div class="card-bottom"><span class="count-pill">Alumni community</span><button class="button ${attending ? "is-done" : ""}" type="button" data-rsvp="${escapeHtml(event.id)}" aria-pressed="${attending}">${attending ? "✓ You're going" : "RSVP to event"}</button></div>
      </article>`;
    }).join("");
    return `${pageHeading("CONNECT IN PERSON", "Events", "Find a gathering, share ideas, and spend time with fellow alumni.")}<div class="card-grid">${cards}</div>`;
  }

  function jobsPage() {
    const cards = jobs.map(function (job) {
      const saved = state.applications.includes(job.id);
      return `<article class="job-card">
        <div class="job-card-top"><span class="job-company" aria-hidden="true">${escapeHtml(getInitials(job.company))}</span><span class="category-tag">${escapeHtml(job.type)}</span></div>
        <h3>${escapeHtml(job.title)}</h3><p>${escapeHtml(job.company)} · ${escapeHtml(job.location)}</p>
        <p>${escapeHtml(job.description)}</p>
        <div class="card-meta"><span>⌖ ${escapeHtml(job.location)}</span><span>${escapeHtml(job.posted)}</span></div>
        <div class="card-bottom"><span class="applied-label">${saved ? "Saved to your demo profile" : "Shared with alumni"}</span><button class="button-secondary ${saved ? "is-done" : ""}" type="button" data-apply="${escapeHtml(job.id)}" aria-pressed="${saved}">${saved ? "✓ Saved" : "Save opportunity"}</button></div>
      </article>`;
    }).join("");
    return `${pageHeading("GROW YOUR CAREER", "Career opportunities", "Explore sample roles shared for the alumni community. Save any that interest you.")}<div class="card-grid">${cards}</div><p class="form-note">These fictional opportunities are for demonstration only. Saving a role does not submit an application.</p>`;
  }

  function forumCard(post) {
    return `<article class="forum-card"><span class="category-tag">${escapeHtml(post.category || "Community")}</span><h3>${escapeHtml(post.title || "Community post")}</h3><p>${escapeHtml(post.body || "")}</p><div class="card-meta"><span>◉ ${escapeHtml(post.author || "Alumni")}</span><span>${escapeHtml(post.date || "Just now")}</span></div></article>`;
  }

  function forumPage() {
    const posts = [...state.posts].reverse().map(forumCard).join("");
    return `${pageHeading("SHARE AND LEARN", "Community forum", "Start a conversation, share an insight, or ask your fellow alumni for advice.")}
      <div class="forum-layout"><section class="forum-list" aria-label="Community posts">${posts || `<div class="panel empty-state"><strong>Be the first to start a conversation</strong><span>Share something with the alumni community.</span></div>`}</section>
      <form class="panel form-panel" id="new-post-form"><h2>Start a conversation</h2>
        <label class="field">Post title<input name="title" maxlength="100" required placeholder="What would you like to discuss?"></label>
        <label class="field">Topic<select name="category"><option>Career advice</option><option>Introductions</option><option>Community</option><option>Learning and development</option></select></label>
        <label class="field">Your message<textarea name="body" maxlength="700" required placeholder="Share a question, idea, or helpful experience..."></textarea></label>
        <button class="button" type="submit">Post to the demo forum</button>
        <p class="form-note">Posts are saved only in this browser. Please don't enter personal or confidential information.</p>
      </form></div>`;
  }

  function directoryPage() {
    const cards = alumni.map(function (person) {
      const searchable = `${person.name} ${person.programme} ${person.year} ${person.location} ${person.role}`.toLowerCase();
      return `<article class="person-card" data-search="${escapeHtml(searchable)}"><span class="person-avatar" aria-hidden="true">${escapeHtml(person.initials)}</span><div><h3>${escapeHtml(person.name)}</h3><p>${escapeHtml(person.role)}</p><p class="person-meta">${escapeHtml(person.programme)} · Class of ${escapeHtml(person.year)}<br>${escapeHtml(person.location)}</p></div></article>`;
    }).join("");
    return `${pageHeading("MEET YOUR NETWORK", "Alumni directory", "Discover sample alumni profiles and the paths they are building.")}
      <div class="filter-row"><span class="count-pill">${alumni.length} sample profiles</span><label class="search-field"><span aria-hidden="true">⌕</span><input id="directory-search" type="search" placeholder="Search name, programme, or location" aria-label="Search alumni directory"></label></div>
      <div class="card-grid" id="directory-list">${cards}</div><p class="empty-state" id="directory-empty" hidden>No alumni match your search. Try another name, programme, or location.</p>`;
  }

  function galleryPage() {
    const cards = galleryItems.map(function (item) {
      return `<article class="gallery-card"><div class="gallery-art" aria-hidden="true">${escapeHtml(item.symbol)}</div><div><strong>${escapeHtml(item.title)}</strong><span>${escapeHtml(item.detail)}</span></div></article>`;
    }).join("");
    return `${pageHeading("MEMORIES AND MILESTONES", "Community gallery", "A sample collection celebrating alumni, campus life, and community.")}<div class="gallery-grid">${cards}</div><p class="form-note">Images are represented by illustrations in this static demo. The PHP version can connect to the live gallery and uploads.</p>`;
  }

  function profilePage() {
    const profile = state.profile;
    return `${pageHeading("YOUR ALUMNI DETAILS", "My profile", "Update the sample profile stored in this browser.")}
      <div class="profile-layout"><section class="panel profile-summary"><span class="profile-big-avatar">${escapeHtml(getInitials(profile.name))}</span><h2>${escapeHtml(profile.name)}</h2><p>${escapeHtml(profile.role)}</p><p>${escapeHtml(profile.programme)} · Class of ${escapeHtml(profile.graduationYear)}</p><div class="profile-divider"></div><p class="profile-value">${escapeHtml(profile.location)}</p><p class="profile-value">${escapeHtml(profile.email)}</p></section>
      <form class="panel form-panel" id="profile-form"><h2>Profile information</h2>
        <label class="field">Full name<input name="name" maxlength="80" required value="${escapeHtml(profile.name)}"></label>
        <label class="field">Current role<input name="role" maxlength="100" value="${escapeHtml(profile.role)}"></label>
        <label class="field">Programme<input name="programme" maxlength="100" value="${escapeHtml(profile.programme)}"></label>
        <label class="field">Graduation year<input name="graduationYear" inputmode="numeric" maxlength="4" value="${escapeHtml(profile.graduationYear)}"></label>
        <label class="field">Location<input name="location" maxlength="100" value="${escapeHtml(profile.location)}"></label>
        <label class="field">Email<input name="email" type="email" maxlength="120" value="${escapeHtml(profile.email)}"></label>
        <label class="field">About me<textarea name="bio" maxlength="500">${escapeHtml(profile.bio)}</textarea></label>
        <button class="button" type="submit">Save demo profile</button>
      </form></div>`;
  }

  function aboutPage() {
    return `${pageHeading("A SAFE PREVIEW", "About this demo", "A static preview of the UNREConnect alumni experience.")}
      <section class="panel about-panel"><span class="category-tag">GitHub Pages friendly</span>
        <h2>What works here?</h2>
        <p>Explore the dashboard, browse sample events and jobs, RSVP to events, save opportunities, search the directory, edit the sample profile, and post in the demo forum. Changes are saved in this browser where local storage is available.</p>
        <h2>What is simulated?</h2>
        <p>This site has no PHP runtime, server, or database. It does not authenticate users, send applications, send email, or publish information to other users. All people, events, jobs, and posts shown here are sample data.</p>
        <h2>Where is the original backend?</h2>
        <p>The existing PHP/MySQL project remains in the <code>alumni/</code> folder. GitHub Pages should publish only the <code>docs/</code> folder, so the PHP source and database configuration are not part of this static site.</p>
        <h2>Reset this browser's demo</h2>
        <p>Clear locally saved profile edits, RSVPs, saved jobs, and forum posts to restore the starting sample data.</p>
        <button class="button-secondary" id="reset-demo" type="button">Reset demo data</button>
      </section>`;
  }

  const renderers = {
    dashboard: dashboardPage,
    events: eventsPage,
    jobs: jobsPage,
    forum: forumPage,
    directory: directoryPage,
    gallery: galleryPage,
    profile: profilePage,
    about: aboutPage
  };

  function render() {
    sectionLabel.textContent = PAGE_TITLES[activePage];
    pageView.innerHTML = renderers[activePage]();
    document.querySelectorAll(".nav-item[data-page]").forEach(function (item) {
      const isActive = item.dataset.page === activePage;
      item.classList.toggle("is-active", isActive);
      if (isActive) item.setAttribute("aria-current", "page");
      else item.removeAttribute("aria-current");
    });
  }

  function navigate(page) {
    const nextPage = validPage(page);
    if (!nextPage) return;
    activePage = nextPage;
    if (window.location.hash !== `#${nextPage}`) window.location.hash = nextPage;
    render();
    setSidebarOpen(false);
    pageContent.focus({ preventScroll: true });
    pageContent.scrollIntoView({ block: "start", behavior: "smooth" });
  }

  function setSidebarOpen(isOpen) {
    sidebar.classList.toggle("is-open", isOpen);
    sidebarBackdrop.classList.toggle("is-visible", isOpen);
    menuToggle.setAttribute("aria-expanded", String(isOpen));
    menuToggle.setAttribute("aria-label", isOpen ? "Close navigation" : "Open navigation");
  }

  function toggleId(listName, id, label) {
    const list = state[listName];
    const index = list.indexOf(id);
    if (index >= 0) list.splice(index, 1);
    else list.push(id);
    saveState();
    render();
    notify(index >= 0 ? `${label} removed from your demo.` : `${label} saved in your demo.`);
  }

  document.addEventListener("click", function (event) {
    const pageButton = event.target.closest("[data-page]");
    if (pageButton) {
      navigate(pageButton.dataset.page);
      return;
    }

    const rsvpButton = event.target.closest("[data-rsvp]");
    if (rsvpButton) {
      const eventItem = events.find((item) => item.id === rsvpButton.dataset.rsvp);
      if (eventItem) toggleId("rsvps", eventItem.id, eventItem.title);
      return;
    }

    const applyButton = event.target.closest("[data-apply]");
    if (applyButton) {
      const job = jobs.find((item) => item.id === applyButton.dataset.apply);
      if (job) toggleId("applications", job.id, job.title);
      return;
    }

    if (event.target.closest("#reset-demo")) {
      if (window.confirm("Reset this browser's demo information to the sample data?")) {
        state = seedState();
        try {
          window.localStorage.removeItem(STORAGE_KEY);
          storageNotice.hidden = true;
        } catch (error) {
          showStorageNotice("The demo was reset for this tab, but browser storage could not be cleared.");
        }
        render();
        notify("Demo data reset.");
      }
    }
  });

  document.addEventListener("submit", function (event) {
    if (event.target.id === "new-post-form") {
      event.preventDefault();
      const formData = new FormData(event.target);
      const title = String(formData.get("title") || "").trim();
      const body = String(formData.get("body") || "").trim();
      if (!title || !body) {
        notify("Add a title and message before posting.");
        return;
      }
      state.posts.push({
        id: `post-${Date.now()}`,
        title,
        category: String(formData.get("category") || "Community"),
        body,
        author: state.profile.name,
        date: "Just now"
      });
      saveState();
      render();
      notify("Your post was added to this browser's demo.");
      return;
    }

    if (event.target.id === "profile-form") {
      event.preventDefault();
      const formData = new FormData(event.target);
      state.profile = {
        name: String(formData.get("name") || "").trim(),
        role: String(formData.get("role") || "").trim(),
        programme: String(formData.get("programme") || "").trim(),
        graduationYear: String(formData.get("graduationYear") || "").trim(),
        location: String(formData.get("location") || "").trim(),
        email: String(formData.get("email") || "").trim(),
        bio: String(formData.get("bio") || "").trim()
      };
      saveState();
      render();
      notify("Your demo profile was saved in this browser.");
    }
  });

  document.addEventListener("input", function (event) {
    if (event.target.id !== "directory-search") return;
    const query = event.target.value.trim().toLowerCase();
    let visibleCount = 0;
    document.querySelectorAll(".person-card").forEach(function (card) {
      const matches = card.dataset.search.includes(query);
      card.hidden = !matches;
      if (matches) visibleCount += 1;
    });
    const emptyMessage = document.getElementById("directory-empty");
    if (emptyMessage) emptyMessage.hidden = visibleCount > 0;
  });

  menuToggle.addEventListener("click", function () {
    setSidebarOpen(!sidebar.classList.contains("is-open"));
  });
  sidebarBackdrop.addEventListener("click", function () {
    setSidebarOpen(false);
  });
  document.addEventListener("keydown", function (event) {
    if (event.key === "Escape") setSidebarOpen(false);
  });
  window.addEventListener("resize", function () {
    if (window.innerWidth > 900) setSidebarOpen(false);
  });
  window.addEventListener("hashchange", function () {
    const hashPage = validPage(window.location.hash.slice(1));
    if (hashPage && hashPage !== activePage) {
      activePage = hashPage;
      render();
    }
  });

  document.getElementById("year").textContent = String(new Date().getFullYear());
  render();
})();
