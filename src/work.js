export const projects = [
  {
    slug: 'robotic-waam',
    title: 'Robotic Wire Arc Additive Manufacturing',
    area: 'Robotic manufacturing',
    intro: 'A six-axis KUKA robot builds metal parts layer by layer using a MIG welding process, supported by a custom G-code-to-KRL toolchain.',
    image: '/waam/02-Welding-cell.webp',
    imageAlt: 'KUKA robotic welding cell used for wire arc additive manufacturing',
    role: 'I developed the G-code-to-KRL transpilation workflow, designed and fabricated the substrate holder, contributed torch-control integration, and integrated temperature measurement using an IRT/ZL-01 pyrometer.',
    stack: 'KUKA KR6 · KRC4 · KRL · G-code · MIG/WAAM · Python',
    repository: 'https://github.com/Wire-Arc-Additive-Manufacturing-WAAM/Transpiler',
    demo: null
  },
  {
    slug: 'autonomous-mobile-robot',
    title: 'Autonomous Mobile Robot',
    area: 'Navigation and computer vision',
    intro: 'A four-wheeled robot combines a simulated game-field environment, mapping and navigation with camera-based potato-leaf disease detection.',
    image: '/amr/01-Game-field.webp',
    imageAlt: 'Autonomous mobile robot game field and simulation setup',
    role: 'I integrated the camera pipeline for potato-leaf disease detection and classification, modelled the game field in Gazebo, supported mapping, and contributed to circuit and chassis design as part of a four-person team.',
    stack: 'ROS 2 · Gazebo · SLAM · EKF · Python · PyTorch · Proteus · Inventor',
    repository: 'https://github.com/Guru5290/Mobile_ML_Robot',
    demo: 'https://drive.google.com/file/d/1_1dMI11JYeT_sgrV9ImtC115Qal-oDeA/view'
  }
];
