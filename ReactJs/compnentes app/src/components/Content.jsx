const skillGroups = [
  { name: 'Frontend development', skills: ['HTML5', 'CSS3', 'Tailwind CSS', 'JavaScript', 'jQuery', 'Responsive Web Design'] },
  { name: 'Backend & programming', skills: ['PHP', 'Python', 'ASP.NET', 'MySQL', 'SQLite'] },
  { name: 'Core web practices', skills: ['DOM Manipulation', 'Client-Side Form Validation', 'Browser LocalStorage', 'UI Structuring'] },
]

function Content() {
  return (
    <main>
      <section className="hero section-shell" id="home">
        <div className="hero-copy">
          <p className="eyebrow"><span className="status-dot" /> Entry-Level IT &amp; Web Developer</p>
          <h1>Dev Maniyar</h1>
          <p className="hero-description">
            B.Sc. (IT) candidate with hands-on project experience building responsive web applications, backend systems, and practical database solutions.
          </p>
          <div className="hero-actions">
            <a className="button button-primary" href="#work">Explore my work <span aria-hidden="true">↘</span></a>
            <a className="text-link" href="#contact">Let’s talk <span aria-hidden="true">↗</span></a>
          </div>
        </div>
        <div className="hero-art" aria-label="Creative code illustration" role="img">
          <div className="orbit orbit-one" />
          <div className="orbit orbit-two" />
          <div className="art-card">
            <span className="art-card-label">CURRENTLY</span>
            <span className="art-card-title">Building practical<br />web experiences.</span>
            <span className="art-card-footer"><span className="status-dot" /> Open to opportunities</span>
          </div>
          <span className="art-spark spark-one">✳</span>
          <span className="art-spark spark-two">✳</span>
        </div>
        <a className="scroll-cue" href="#about"><span /> Scroll to explore</a>
      </section>

      <section className="about section-shell" id="about">
        <div className="section-heading">
          <p className="eyebrow">Professional summary</p>
          <h2>Detail-oriented.<br /><span>Practical by design.</span></h2>
        </div>
        <div className="about-copy">
          <p>
            Detail-oriented B.Sc. (IT) candidate with a strong academic record and
            hands-on project experience building responsive web applications,
            dynamic user interfaces, and database-backed systems. Proficient in
            HTML, CSS, JavaScript, PHP, Python, ASP.NET, MySQL, and SQLite.
            Eager to apply practical development skills and problem-solving
            abilities in an entry-level IT or web development role.
          </p>
        </div>
      </section>

      <section className="skills-section section-shell" id="skills">
        <div className="section-heading">
          <p className="eyebrow">What I work with</p>
          <h2>Skills &amp; tools</h2>
          <p className="section-intro">Frontend, backend, database, and core web development capabilities.</p>
        </div>
        <div className="skill-groups">
          {skillGroups.map((group) => (
            <article className="skill-group" key={group.name}>
              <h3>{group.name}</h3>
              <div className="skills">
                {group.skills.map((skill, index) => (
                  <span key={`${group.name}-${index}`}>{skill}</span>
                ))}
              </div>
            </article>
          ))}
        </div>
      </section>

      <section className="education section-shell" id="education">
        <div className="work-heading">
          <div>
            <p className="eyebrow">My learning journey</p>
            <h2>Education</h2>
          </div>
        </div>
        <div className="education-grid">
          <article className="education-card">
            <span className="education-level">HIGHER EDUCATION</span>
            <h3>B.Sc. (IT)</h3>
            <p>Bachelor of Science in Information Technology</p>
            <span className="education-years">2023 — 2026</span>
          </article>
          <article className="education-card">
            <span className="education-level">HIGHER SECONDARY</span>
            <h3>12th Pass</h3>
            <p>Higher Secondary examination</p>
            <span className="education-years">2021 — 2023 · 88%</span>
          </article>
          <article className="education-card">
            <span className="education-level">SECONDARY</span>
            <h3>10th Pass</h3>
            <p>Secondary examination</p>
            <span className="education-years">2019 — 2021 · 97%</span>
          </article>
          <article className="education-card result-card">
            <span className="education-level">B.SC. (IT) RESULT</span>
            <h3>71.39</h3>
            <p>Current academic performance</p>
            <span className="education-years">2023 — 2026</span>
          </article>
        </div>
      </section>

      <section className="work section-shell" id="work">
        <div className="work-heading">
          <div>
            <p className="eyebrow">Selected academic work</p>
            <h2>Projects</h2>
          </div>
          <span className="work-count">01 — 03</span>
        </div>
        <div className="project-grid">
          <article className="project-card project-sage">
            <div className="project-visual visual-sage">
              <span className="visual-window"><span /><span /><span /><b>ONLINE PIZZA</b><i>Delivery<br />ordering system</i></span>
            </div>
            <div className="project-meta"><div><h3>Online Pizza Delivery System</h3><p>End-to-end pizza selection and delivery workflow.</p></div></div>
            <span className="project-type">HTML · CSS · PHP · MySQL · COLLEGE PROJECT</span>
          </article>
          <article className="project-card project-lilac">
            <div className="project-visual visual-lilac">
              <span className="visual-dashboard"><b>HOTEL <span>MANAGEMENT</span></b><i>Operational dashboard</i><em>Rooms &<br /><small>guest records</small></em><span className="dashboard-line" /></span>
            </div>
            <div className="project-meta"><div><h3>Hotel Management System</h3><p>Database-backed hotel operations and tracking.</p></div></div>
            <span className="project-type">PYTHON · SQLITE · COLLEGE PROJECT</span>
          </article>
          <article className="project-card project-peach">
            <div className="project-visual visual-peach">
              <span className="visual-type">RESPONSIVE WEB<br /><b>E-COMMERCE</b><i>Product search, filters, cart, and onboarding.</i><em>Practice project ↗</em></span>
            </div>
            <div className="project-meta"><div><h3>Responsive E-Commerce &amp; Onboarding</h3><p>Interactive shopping and job onboarding interfaces.</p></div></div>
            <span className="project-type">HTML5 · TAILWIND CSS · JAVASCRIPT · JQUERY</span>
          </article>
        </div>
      </section>

      <section className="contact section-shell" id="contact">
        <div>
          <p className="eyebrow">83201 59929 · Block No. 303, Jyotirh Apartment, Gurudwarana Chowk, Rajkot</p>
          <h2>Let’s build<br /> <span>something useful.</span></h2>
        </div>
        <a className="button button-dark" href="mailto:devmaniyar2005@gmail.com">Get in touch <span aria-hidden="true">↗</span></a>
      </section>
    </main>
  )
}

export default Content
