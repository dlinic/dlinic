import { createDietNutritionGuideScreen } from './DietNutritionGuideScreen.js';

export default {
  title: '4. السجلات والروشتات والمتابعة الطبية (Medical Records & Prescriptions)/DietNutritionGuideScreen (الحمية والتغذية العلاجية)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createDietNutritionGuideScreen(args),
};

export const DefaultNutrition = {};
