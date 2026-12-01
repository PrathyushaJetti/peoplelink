
document.addEventListener("DOMContentLoaded", function () {
    "use strict";

    const page = document.querySelector(".pl-jobs-page");
    if (!page) return;

    const scopeButtons = page.querySelectorAll("[data-job-scope]");
    const cards = Array.from(page.querySelectorAll("#pljJobGrid .plj-job-card")); // only Latest Jobs is filtered
    const form = page.querySelector("#pljSearchForm");

    const keyword = page.querySelector("#pljKeyword");
    const company = page.querySelector("#pljCompany");
    const location = page.querySelector("#pljLocation");
    const experience = page.querySelector("#pljExperience");
    const category = page.querySelector("#pljCategory");

    const resultCount = page.querySelector("#pljResultCount");
    const scopeLabel = page.querySelector("#pljScopeLabel");
    const empty = page.querySelector("#pljEmpty");
    const emptyReset = page.querySelector("#pljEmptyReset");
    const viewAll = page.querySelector("#pljViewAll");
    const recommended = page.querySelector("#pljRecommended");
    const toast = page.querySelector("#pljToast");

    const modal = page.querySelector("#pljJobModal");
    const modalTitle = page.querySelector("#pljModalTitle");
    const modalCompany = page.querySelector("#pljModalCompany");
    const modalTag = page.querySelector("#pljModalTag");
    const modalMeta = page.querySelector("#pljModalMeta");
    const modalOverview = page.querySelector("#pljModalOverview");
    const modalQualification = page.querySelector("#pljModalQualification");
    const modalSalary = page.querySelector("#pljModalSalary");
    const modalContinue = page.querySelector("#pljModalContinue");

    let activeScope = "community";
    let toastTimer;
    let lastFocusedElement = null;

    const savedJobs = new Set();

    function clean(value) {
        return String(value || "").trim().toLowerCase();
    }

    function jobData(card) {
        return {
            title: card.dataset.title || "",
            company: card.dataset.company || "",
            location: card.dataset.location || "",
            experience: card.dataset.experience || "",
            category: card.dataset.category || "",
            skills: card.dataset.skills || "",
            qualification: card.dataset.qualification || "",
            salary: card.dataset.salary || "",
            date: card.dataset.date || "",
            scope: card.dataset.scope || "community"
        };
    }

    function notify(message) {
        if (!toast) return;

        toast.textContent = message;
        toast.classList.add("show");

        window.clearTimeout(toastTimer);

        toastTimer = window.setTimeout(function () {
            toast.classList.remove("show");
        }, 2600);
    }

    // page category keys -> category slugs used by the jobs backend
    const CATEGORY_SLUG = { it: "it-software", sales: "sales-marketing", finance: "banking-finance", healthcare: "healthcare", education: "education",
        engineering: "engineering", administration: "administration", hr: "hr", hospitality: "hospitality", government: "government",
        remote: "work-from-home", internship: "internship", other: "other" };

    function goResults(params) {
        const q = new URLSearchParams();
        Object.keys(params).forEach(function (k) { if (params[k]) q.set(k, params[k]); });
        window.location.href = "job-search-results.php?" + q.toString();
    }

    function getFilters() {
        return {
            keyword: clean(keyword.value),
            company: clean(company.value),
            location: clean(location.value),
            experience: clean(experience.value),
            category: clean(category.value)
        };
    }

    function experienceMatches(jobValue, selectedValue) {
        if (!selectedValue) return true;

        if (selectedValue === "fresher") {
            return jobValue === "fresher";
        }

        if (selectedValue === "0-2") {
            return jobValue === "0-2" || jobValue === "fresher";
        }

        if (selectedValue === "2-5") {
            return jobValue === "2-5";
        }

        return jobValue === selectedValue;
    }

    function categoryMatches(job, selectedCategory) {
        if (!selectedCategory) return true;

        if (selectedCategory === "remote") {
            return clean(job.location).includes("remote");
        }

        return clean(job.category) === selectedCategory;
    }

    function matches(card, filters) {
        const job = jobData(card);

        if (job.scope !== activeScope) return false;

        const searchable = clean([
            job.title,
            job.company,
            job.skills,
            job.qualification,
            job.category
        ].join(" "));

        if (filters.keyword && !searchable.includes(filters.keyword)) {
            return false;
        }

        if (
            filters.company &&
            !clean(job.company).includes(filters.company)
        ) {
            return false;
        }

        if (
            filters.location &&
            !clean(job.location).includes(filters.location)
        ) {
            return false;
        }

        if (!experienceMatches(job.experience, filters.experience)) {
            return false;
        }

        if (!categoryMatches(job, filters.category)) {
            return false;
        }

        return true;
    }

    function renderJobs() {
        const filters = getFilters();
        let count = 0;

        cards.forEach(function (card) {
            const visible = matches(card, filters);

            card.hidden = !visible;

            if (visible) count++;
        });

        if (resultCount) {
            resultCount.textContent =
                count + (count === 1 ? " opportunity" : " opportunities");
        }

        if (scopeLabel) {
            scopeLabel.innerHTML = activeScope === "community"
                ? '<i class="fa-solid fa-users"></i> Community Jobs'
                : '<i class="fa-solid fa-earth-asia"></i> Global Jobs';
        }

        if (empty) {
            empty.hidden = count > 0;
        }

        if (viewAll) {
            viewAll.hidden = count === 0;
        }
    }

    function selectScope(scope, scrollToJobs) {
        if (!["community", "global"].includes(scope)) return;

        activeScope = scope;

        scopeButtons.forEach(function (button) {
            const selected = button.dataset.jobScope === scope;

            button.classList.toggle("active", selected);
            button.setAttribute("aria-pressed", String(selected));
        });

        renderJobs();

        if (scrollToJobs) {
            page.querySelector("#plj-latest").scrollIntoView({
                behavior: "smooth",
                block: "start"
            });
        }
    }

    function resetFilters() {
        if (form) form.reset();
        renderJobs();
    }

    function formatExperience(value) {
        const labels = {
            fresher: "Fresher",
            "0-2": "0–2 Years",
            "2-5": "2–5 Years",
            "5+": "5+ Years"
        };

        return labels[value] || "Not specified";
    }

    function addModalMeta(iconName, text) {
        const span = document.createElement("span");
        const icon = document.createElement("i");

        icon.className = iconName;
        span.appendChild(icon);
        span.appendChild(document.createTextNode(" " + text));

        modalMeta.appendChild(span);
    }

    function openModal(card) {
        const job = jobData(card);

        if (!modal) return;

        lastFocusedElement = document.activeElement;

        modalTitle.textContent = job.title;
        modalCompany.textContent = job.company;
        modalTag.textContent = job.scope === "community"
            ? "Community Job"
            : "Global Job";

        modalTag.classList.toggle(
            "plj-community-tag",
            job.scope === "community"
        );

        modalTag.classList.toggle(
            "plj-global-tag",
            job.scope === "global"
        );

        modalMeta.replaceChildren();

        addModalMeta("fa-solid fa-location-dot", job.location);
        addModalMeta("fa-solid fa-briefcase", formatExperience(job.experience));
        addModalMeta("fa-regular fa-clock", job.date);

        modalOverview.textContent =
            "Explore the " + job.title + " opportunity at " + job.company +
            ". Review the role requirements and confirm your suitability.";

        modalQualification.textContent =
            job.qualification || "Please check the full job listing.";

        modalSalary.textContent = job.salary
            ? "Salary Range: " + job.salary
            : "Salary not disclosed";

        modalContinue.href =
            "job-details.php?title=" + encodeURIComponent(job.title);

        modal.classList.add("is-open");
        modal.setAttribute("aria-hidden", "false");
        document.body.style.overflow = "hidden";

        const closeButton = modal.querySelector(".plj-modal-close");
        if (closeButton) closeButton.focus();
    }

    function closeModal() {
        if (!modal) return;

        modal.classList.remove("is-open");
        modal.setAttribute("aria-hidden", "true");
        document.body.style.overflow = "";

        if (lastFocusedElement) lastFocusedElement.focus();
    }

    // Switch between Community Jobs and Global Jobs.
    // Community Jobs / Global Jobs cards open the matching job results page
    scopeButtons.forEach(function (button) {
        button.addEventListener("click", function () {
            goResults({ scope: button.dataset.jobScope });
        });
    });

    // Search and filter.
    if (form) {
        form.addEventListener("submit", function (event) {
            event.preventDefault();
            const f = getFilters();
            goResults({
                keyword: (f.keyword + " " + f.company).trim(),
                location: f.location,
                category: CATEGORY_SLUG[f.category] || "",
                scope: "all"
            });
        });

        form.addEventListener("reset", function () {
            window.setTimeout(renderJobs, 0);
        });
    }

    if (emptyReset) {
        emptyReset.addEventListener("click", function () {
            resetFilters();
            notify("Filters cleared.");
        });
    }

    // Browse by category.
    page.querySelectorAll(".plj-category-card[data-category]").forEach(function (button) {
        button.addEventListener("click", function () {
            goResults({ category: CATEGORY_SLUG[button.dataset.category] || "", scope: "all" });
        });
    });

    // Save and unsave demo jobs.
    cards.forEach(function (card) {
        const saveButton = card.querySelector(".plj-save-btn");

        if (!saveButton) return;

        // saved jobs live in the member's PeopleLink account (jobs_save_toggle)
        saveButton.addEventListener("click", async function () {
            if (!window.PL || !PL.requireLogin()) return;
            saveButton.disabled = true;
            try {
                const r = await PL.post("jobs_save_toggle", { id: saveButton.dataset.jobId });
                if (!r.ok) { notify(r.error || "Could not save this job."); return; }
                saveButton.classList.toggle("is-saved", !!r.saved);
                saveButton.setAttribute("aria-pressed", r.saved ? "true" : "false");
                saveButton.innerHTML = r.saved ? '<i class="fa-solid fa-bookmark"></i>' : '<i class="fa-regular fa-bookmark"></i>';
                notify(r.message || (r.saved ? "Job saved successfully." : "Job removed from saved jobs."));
            } catch (e) { /* redirected to login */ } finally { saveButton.disabled = false; }
        });

        const viewButton = card.querySelector("[data-view-job]");

        if (viewButton) {
            viewButton.addEventListener("click", function () {
                openModal(card);
            });
        }
    });

    // Modal close actions.
    if (modal) {
        modal.querySelectorAll("[data-close-modal]").forEach(function (button) {
            button.addEventListener("click", closeModal);
        });

        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape" && modal.classList.contains("is-open")) {
                closeModal();
            }
        });
    }

    if (viewAll) {
        viewAll.addEventListener("click", function () {
            const f = getFilters();
            const q = new URLSearchParams();
            if (f.keyword || f.company) q.set("keyword", (f.keyword + " " + f.company).trim());
            if (f.location) q.set("location", f.location);
            q.set("scope", activeScope || "all");
            window.location.href = "job-search-results.php?" + q.toString();
        });
    }

    if (recommended) {
        recommended.addEventListener("click", function () {
            // recommendations need the member's job profile: login first, then come back here
            window.location.href = (recommended.dataset.login || "/peoplelink/matrimoney/login.php") + "?next=" + encodeURIComponent("/peoplelink/first/job/jobs-home.php#plj-for-you");
        });
    }

    // Default selection.
    selectScope("community", false);
});
