import pizzaProject from '../assets/project-pizza.svg'
import hotelProject from '../assets/project-hotel.svg'
import shopProject from '../assets/project-shop.svg'
import portfolioProject from '../assets/project-portfolio.svg'

const projects = [
  {
    number: '01',
    title: 'Online Pizza Delivery System',
    category: 'Full-stack web application',
    result: 'College project',
    image: pizzaProject,
    imageAlt: 'Illustration of a pizza ordering menu and order summary',
    overview: 'A web-based ordering experience that brings menu browsing and delivery order management into one flow.',
    stack: ['HTML', 'CSS', 'PHP', 'MySQL'],
    features: ['Browse pizza menu items', 'Build and review an order', 'Submit delivery details', 'Store menu and order data'],
    built: 'The interface is structured with HTML and CSS, while PHP handles the server-side order flow and MySQL stores the related menu and order data.',
    takeaway: 'Connect a customer-facing interface to server-side processing and persistent relational data.',
    workflow: ['Browse the pizza menu and choose an item.', 'Add selections to the order and review the order summary.', 'Enter delivery details and submit the order for processing.'],
    instructions: ['Open the ordering page.', 'Select a pizza and add it to the order.', 'Review the selected items, complete the delivery fields, and submit.'],
  },
  {
    number: '02',
    title: 'Hotel Management System',
    category: 'Desktop & database application',
    result: 'Database project',
    image: hotelProject,
    imageAlt: 'Illustration of a hotel room dashboard with room and guest records',
    overview: 'A small management system for keeping hotel room, guest, and reservation information organized.',
    stack: ['Python', 'SQLite'],
    features: ['Keep room information together', 'Create and review guest records', 'Track reservation details', 'Save information in a local database'],
    built: 'Python provides the application logic and SQLite keeps the project data in a lightweight local database, making it suitable for a standalone academic project.',
    takeaway: 'Model related records and use local persistence to keep updates available between sessions.',
    workflow: ['Open the management dashboard and review current records.', 'Add or find a guest and connect the guest to a room reservation.', 'Update the reservation or room information when details change.'],
    instructions: ['Start the application and open the room or guest records.', 'Use the available form to add a guest or reservation.', 'Save the record, then return to the list to review the updated information.'],
  },
  {
    number: '03',
    title: 'Responsive E-Commerce Interface',
    category: 'Frontend practice project',
    result: 'UI practice',
    image: shopProject,
    imageAlt: 'Illustration of a responsive product catalog with filters and a shopping cart',
    overview: 'A shopping interface focused on product discovery, filtering, cart interactions, and a clear onboarding flow.',
    stack: ['HTML5', 'Tailwind CSS', 'JavaScript', 'jQuery'],
    features: ['Search and filter product listings', 'Add products to a cart', 'Review selected items', 'Follow an onboarding flow', 'Adapt the layout to smaller screens'],
    built: 'The layout uses responsive HTML and Tailwind CSS, with JavaScript and jQuery providing interactive product search, filters, cart updates, and onboarding behavior.',
    takeaway: 'Build responsive interfaces where user input updates the visible products and shopping state.',
    workflow: ['Browse the catalog or search for a product.', 'Narrow the list with filters and add an item to the cart.', 'Review the cart, then continue through the onboarding prompts.'],
    instructions: ['Open the catalog on desktop or mobile.', 'Search or filter to find an item and add it to the cart.', 'Open the cart to check the selection and follow the onboarding steps.'],
  },
  {
    number: '04',
    title: 'Developer Portfolio',
    category: 'Personal website',
    result: 'Personal project',
    image: portfolioProject,
    imageAlt: 'Illustration of the developer portfolio with its navigation and project cards',
    overview: 'A multi-page portfolio presenting professional background, services, selected projects, notes, and contact details.',
    stack: ['React', 'Vite', 'CSS'],
    features: ['Navigate between dedicated pages', 'Read project case studies and insights', 'Responsive layout for mobile and desktop', 'Direct email and phone contact links'],
    built: 'The site is composed of reusable React components and styled with responsive CSS. Vite provides the local development server and production build.',
    takeaway: 'Organize a small multi-page experience with reusable components, clear navigation, and responsive styling.',
    workflow: ['Start on the home page and review the introduction.', 'Use the navigation to explore services, project case studies, and insights.', 'Open Contact to find the email, phone, and location details.'],
    instructions: ['Choose a page from the top navigation.', 'Scroll through its sections to read the details.', 'Use the email or phone links on Contact to get in touch.'],
  },
]

function ProjectSteps({ title, steps }) {
  return (
    <section className="project-detail-block">
      <h3>{title}</h3>
      <ol>
        {steps.map((step) => <li key={step}>{step}</li>)}
      </ol>
    </section>
  )
}

function ProjectsPage() {
  return (
    <main className="inner-page">
      <section className="page-hero compact section-shell">
        <p className="eyebrow">Project archive</p>
        <h1>Selected work,<br /><span>built with purpose.</span></h1>
        <p>Explore what each project does, how it was put together, and the steps to try its main workflow.</p>
      </section>
      <section className="project-list section-shell" aria-label="Project case studies">
        {projects.map((project) => (
          <article className="project-case-study" key={project.number}>
            <div className="project-case-heading">
              <div>
                <div className="project-case-label">
                  <span>{project.number}</span>
                  <span>{project.category}</span>
                </div>
                <h2>{project.title}</h2>
                <p className="project-overview">{project.overview}</p>
              </div>
              <div className="project-result">
                <span>Project type</span>
                <strong>{project.result}</strong>
              </div>
            </div>

            <div className="project-case-content">
              <figure className="project-preview">
                <img src={project.image} alt={project.imageAlt} />
                <figcaption>Project concept illustration</figcaption>
              </figure>
              <div className="project-details">
                <section className="project-detail-block">
                  <h3>How it was built</h3>
                  <p>{project.built}</p>
                  <p className="project-takeaway"><strong>What this project demonstrates:</strong> {project.takeaway}</p>
                  <div className="project-stack">
                    {project.stack.map((item) => <span key={item}>{item}</span>)}
                  </div>
                </section>
                <section className="project-detail-block">
                  <h3>Key features</h3>
                  <ul className="project-feature-list">
                    {project.features.map((feature) => <li key={feature}>{feature}</li>)}
                  </ul>
                </section>
                <ProjectSteps title="How it works" steps={project.workflow} />
                <ProjectSteps title="How to use it" steps={project.instructions} />
              </div>
            </div>
          </article>
        ))}
      </section>
    </main>
  )
}

export default ProjectsPage
