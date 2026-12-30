const projects = [
  { number: '01', title: 'Online Pizza Delivery System', category: 'Full-stack web application', text: 'A complete ordering workflow for browsing pizzas, managing selections, placing orders, and handling delivery records.', stack: ['HTML', 'CSS', 'PHP', 'MySQL'], result: 'College project' },
  { number: '02', title: 'Hotel Management System', category: 'Desktop & database application', text: 'Operational software for managing rooms, guest records, reservations, and hotel activity through a structured SQLite database.', stack: ['Python', 'SQLite', 'Tkinter'], result: 'Database project' },
  { number: '03', title: 'Responsive E-Commerce Interface', category: 'Frontend practice project', text: 'A polished shopping experience with product discovery, filtering, onboarding, and interactive browser-side behavior.', stack: ['JavaScript', 'jQuery', 'Tailwind CSS'], result: 'UI practice' },
  { number: '04', title: 'Developer Portfolio', category: 'Personal website', text: 'A responsive portfolio system presenting my education, technical skills, projects, services, and professional contact details.', stack: ['React', 'Vite', 'CSS'], result: 'Live portfolio' },
]

function ProjectsPage() {
  return (
    <main className="inner-page">
      <section className="page-hero compact section-shell">
        <p className="eyebrow">Project archive</p>
        <h1>Selected work,<br /><span>built with purpose.</span></h1>
      </section>
      <section className="project-list section-shell">
        {projects.map((project, index) => (
          <article className={`project-row project-row-${index + 1}`} key={project.number}>
            <div className="project-row-number">{project.number}</div>
            <div className="project-row-main">
              <p className="project-category">{project.category}</p>
              <h2>{project.title}</h2>
              <p>{project.text}</p>
              <div className="project-stack">{project.stack.map((item) => <span key={item}>{item}</span>)}</div>
            </div>
            <div className="project-result">
              <span>Outcome</span>
              <strong>{project.result}</strong>
            </div>
          </article>
        ))}
      </section>
    </main>
  )
}

export default ProjectsPage
