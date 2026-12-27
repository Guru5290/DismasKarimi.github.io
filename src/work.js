export const projects=[
 {id:'waam',title:'Robotic Metal 3D Printing',area:'Additive manufacturing',
 intro:'A six-axis KUKA robot builds metal parts layer by layer with a low-cost MIG welder.',
 role:'In a team of two, I wrote the transpiler that turns G-code into KUKA Robot Language (KRL). I also designed and fabricated the substrate holder, implemented torch control and integrated an IRT/ZL-01 pyrometer to measure the temperature of the molten metal.',
 stack:'KUKA • KRL • G-code • MIG welding',repo:'Wire-Arc-Additive-Manufacturing-WAAM/Transpiler'},
 {id:'amr',title:'Autonomous Mobile Robot',area:'Navigation & computer vision',
 intro:'A four-wheeled robot maps a game field, navigates it and identifies disease on potato leaves.',
 role:'I integrated the camera for disease detection and classification, modeled the game field in Gazebo and worked on mapping. I also supported circuit and chassis design on our four-person team.',
 stack:'ROS 2 • SLAM • EKF • Python • PyTorch • Proteus • Inventor',repo:'Guru5290/Mobile_ML_Robot',demo:'https://drive.google.com/file/d/1_1dMI11JYeT_sgrV9ImtC115Qal-oDeA/view'},
 {id:'chess',title:'Chess Robotic Arm',area:'Mechanical design · In progress',
 intro:'A robotic opponent for children and adults that plays on an ordinary chessboard.',
 role:'I’m designing the arm and gripper in Fusion 360. The challenge is to pick up and place pieces of different shapes without knocking over their neighbors or modifying the board.',
 stack:'Autodesk Fusion 360 • Mechanical design'}
];
